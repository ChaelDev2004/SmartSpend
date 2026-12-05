# Expense Tracker API (updated)

Base path: `/api/expenses`  
Auth: `Authorization: Bearer {sanctum_token}`  
Middleware: `auth:sanctum` + `expense.access`

---

## How it works (today)

Money rules are the same as the web tracker.

### 1) Income first

You **cannot add an expense** until you have at least one income transaction (lifetime income &gt; 0).

| Action | Allowed with ₱0 income? |
|--------|-------------------------|
| Add income | Yes |
| Add expense | No → `422` `Add income first before recording expenses.` |
| Set spending limit | No → needs income |
| Create / fund goal | No → needs income |

Use `summary.has_income` / `available.can_add_expense` to disable the Expense UI.

### 2) Available income math

```
available_balance  = lifetime_income − lifetime_expenses
reserved_for_limits = sum of (limit − spent_this_month) for each limit (min 0)
free_to_spend      = max(0, available_balance − reserved_for_limits)
```

**Example — Food limit**

1. Income ₱10,000 → `free_to_spend` 10000  
2. Set Food limit ₱3,000 → reserves 3000 → `free_to_spend` 7000  
3. Spend Food ₱500 → cash down; reserve becomes 2500; free stays 7000  
4. When Food spent reaches ₱3,000 → limit reached message; further Food spend still lowers cash

### 3) Goals decrease income

`POST /goals/{id}/add` (and initial `saved_amount` on create) creates a **Savings** expense and lowers available income.

Deleting a goal does **not** reverse past Savings expenses.

### 4) Response field `available`

Most write/list endpoints now return:

```json
"available": {
  "has_income": true,
  "can_add_expense": true,
  "lifetime_income": 10000,
  "lifetime_expenses": 3500,
  "available_balance": 6500,
  "reserved_for_limits": 2500,
  "free_to_spend": 4000
}
```

---

## Endpoints

### Transactions

| Method | Path | Notes |
|--------|------|--------|
| GET | `/api/expenses` | List + `summary` + `available` |
| POST | `/api/expenses` | Income or expense (expense gated) |
| GET | `/api/expenses/{id}` | One row |
| PUT | `/api/expenses/{id}` | Partial update; expense rules apply |
| DELETE | `/api/expenses/{id}` | Soft delete |
| GET | `/api/expenses/categories` | Includes `Savings` under expense |
| GET | `/api/expenses/summary?period=month\|year\|all` | Period totals + available flags |

#### POST body

```json
{
  "type": "expense",
  "amount": 150.5,
  "category": "Food",
  "notes": "Lunch",
  "transaction_date": "2026-05-01"
}
```

`type`: `expense` | `income`  
Expense categories: Food, Transportation, Bills, Entertainment, Travelling, Health, Education, Shopping, **Savings**, Others  
Income categories: Salary, Allowance, Freelance, Business, Gift, Others

#### POST success extras

- `limit_reached`: string or `null` (e.g. Food limit filled)
- `summary` / `available`: refreshed balances

#### Common errors (`422`)

- No income yet for expense  
- Not enough `available_balance` to spend  
- Category does not match type  

---

### Spending limits

| Method | Path |
|--------|------|
| GET | `/api/expenses/limits` |
| POST | `/api/expenses/limits` |
| PUT | `/api/expenses/limits/{id}` |
| DELETE | `/api/expenses/limits/{id}` |

**POST body**

```json
{ "category": "Food", "amount": 3000 }
```

- `category`: expense category, or `null` / omit / `""` for **All spending**
- Reserves unspent amount from `free_to_spend`
- Response includes `available` and limit progress (`spent`, `remaining`, `status`: `ok|warn|over`)

---

### Achievement goals

| Method | Path |
|--------|------|
| GET | `/api/expenses/goals` |
| POST | `/api/expenses/goals` |
| PUT | `/api/expenses/goals/{id}` |
| POST | `/api/expenses/goals/{id}/add` |
| DELETE | `/api/expenses/goals/{id}` |

**Create**

```json
{
  "name": "Emergency fund",
  "target_amount": 20000,
  "saved_amount": 500,
  "target_date": "2026-12-31"
}
```

`saved_amount` &gt; 0 immediately funds via a Savings expense (must fit in `free_to_spend`).

**Add progress**

```json
{ "amount": 1000 }
```

Creates Savings expense; returns `achievement_unlocked` when filled.

**Update**

- Can change name / target / date  
- Increasing `saved_amount` funds the **delta** (creates Savings expense)  
- Lowering `saved_amount` is rejected  

---

## Mobile UI checklist

1. On open → `GET /summary?period=month`  
2. If `can_add_expense === false` → force Income, disable Expense / Limits / Goals funding  
3. Show **Available income** = `free_to_spend`, subtitle cash + reserved  
4. After every write → refresh from returned `available`  
5. Food limit example: set limit → reserve; log Food expenses → cash drops; watch `limit_reached`  
6. Goal “Fill more” → `POST /goals/{id}/add` → expect Savings expense in transactions  

---

## Auth / roles

Allowed when `expense.access` passes (working, non_working, business, students, instructors, admins, etc. — same as web tracker).
