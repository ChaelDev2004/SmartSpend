@props([
    'subjectId',
    'canEngage' => false,
    'liked' => false,
    'likesCount' => 0,
    'commentsCount' => 0,
    'reposted' => false,
    'repostsCount' => 0,
    'comments' => null,
    'likeUrl',
    'commentUrl',
    'repostUrl' => null,
    'deleteTemplate',
    'layout' => 'full',
])

@php
    $comments = collect($comments ?? []);
@endphp

@if($canEngage)
@once
<style>
.ce-wrap { --ce-ink: var(--ink, #12332c); --ce-accent: var(--accent, #0e7c6b); --ce-muted: var(--text-secondary, #6b7f79); --ce-line: var(--border, rgba(14,124,107,.14)); --ce-soft: var(--surface, #f3f8f6); color: var(--ce-ink); }
.ce-bar { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
.ce-like, .ce-stat {
    display:inline-flex; align-items:center; gap:8px; border-radius:999px; border:1.5px solid var(--ce-line);
    background:#fff; color:var(--ce-ink); font: inherit; font-weight:800; font-size:.84rem; padding:8px 14px;
}
.ce-like { cursor:pointer; }
.ce-like:hover { border-color: var(--ce-accent); color: var(--ce-accent); }
.ce-like.is-on { background: var(--ce-accent); border-color: var(--ce-accent); color:#fff; }
.ce-like:disabled { opacity:.65; cursor:progress; }
.ce-stat { color: var(--ce-muted); }
.ce-form { display:grid; gap:10px; margin-top:16px; }
.ce-form textarea {
    width:100%; min-height:88px; resize:vertical; border:1.5px solid var(--ce-line); border-radius:16px;
    padding:12px 14px; font: inherit; color: var(--ce-ink); background:#fff;
}
.ce-form textarea:focus { outline:0; border-color: var(--ce-accent); box-shadow:0 0 0 3px rgba(14,124,107,.12); }
.ce-form button[data-ce-submit] {
    justify-self: start; border: 0; border-radius: 999px; background: var(--ce-accent); color: #fff;
    font: inherit; font-weight: 800; font-size: .84rem; padding: 8px 16px; cursor: pointer;
}
.ce-form button[data-ce-submit]:hover { background: #0b5c4e; }
.ce-form button:disabled { opacity:.7; cursor:progress; }
.ce-list { display:grid; gap:12px; margin-top:18px; }
.ce-item { display:flex; gap:12px; padding:12px 0; border-bottom:1px solid var(--ce-line); }
.ce-item:last-child { border-bottom:0; }
.ce-avatar { width:38px; height:38px; border-radius:12px; object-fit:cover; background: var(--ce-soft); display:grid; place-items:center; font-size:.75rem; font-weight:800; color: var(--ce-accent); flex-shrink:0; overflow:hidden; }
.ce-avatar img { width:100%; height:100%; object-fit:cover; }
.ce-item strong { display:block; font-size:.88rem; }
.ce-item p { margin:4px 0 0; font-size:.9rem; line-height:1.5; white-space:pre-wrap; }
.ce-meta { color: var(--ce-muted); font-size:.75rem; font-weight:600; }
.ce-del { border:0; background:none; color: var(--ce-muted); font-size:.75rem; font-weight:800; cursor:pointer; padding:0; }
.ce-del:hover { color:#ef4444; }
.ce-empty { color: var(--ce-muted); font-size:.9rem; margin:12px 0 0; }
.ce-wrap .visually-hidden { position:absolute; width:1px; height:1px; padding:0; margin:-1px; overflow:hidden; clip:rect(0,0,0,0); border:0; }
</style>
@endonce

<div class="ce-wrap" data-ce-root
     data-like-url="{{ $likeUrl }}"
     data-comment-url="{{ $commentUrl }}"
     data-repost-url="{{ $repostUrl }}"
     data-delete-template="{{ $deleteTemplate }}">
    <div class="ce-bar">
        <button type="button" class="ce-like {{ $liked ? 'is-on' : '' }}" data-ce-like aria-pressed="{{ $liked ? 'true' : 'false' }}">
            <i class="{{ $liked ? 'fas' : 'far' }} fa-heart" aria-hidden="true"></i>
            <span data-ce-like-label>{{ $liked ? 'Liked' : 'Like' }}</span>
            <span data-ce-likes-count>{{ $likesCount }}</span>
        </button>
        @if($repostUrl)
            <button type="button" class="ce-like {{ $reposted ? 'is-on' : '' }}" data-ce-repost aria-pressed="{{ $reposted ? 'true' : 'false' }}">
                <i class="fas fa-retweet" aria-hidden="true"></i>
                <span data-ce-repost-label>{{ $reposted ? 'Reposted' : 'Repost' }}</span>
                <span data-ce-reposts-count>{{ $repostsCount }}</span>
            </button>
        @endif
        <span class="ce-stat">
            <i class="far fa-comment" aria-hidden="true"></i>
            <span data-ce-comments-count>{{ $commentsCount }}</span>
            <span data-ce-comments-word>{{ \Illuminate\Support\Str::plural('comment', $commentsCount) }}</span>
        </span>
    </div>

    @if($layout === 'full')
        <form class="ce-form" data-ce-form>
            <label class="visually-hidden" for="ce-body-{{ $subjectId }}">Write a comment</label>
            <textarea id="ce-body-{{ $subjectId }}" name="body" maxlength="1000" required placeholder="Write a comment…"></textarea>
            <button type="submit" data-ce-submit>Post comment</button>
        </form>

        <div class="ce-list" data-ce-list>
            @forelse($comments as $comment)
                <article class="ce-item" data-ce-item="{{ $comment['id'] }}">
                    <div class="ce-avatar">
                        @if($comment['user']['avatar_url'] ?? null)
                            <img src="{{ $comment['user']['avatar_url'] }}" alt="">
                        @else
                            {{ $comment['user']['initials'] ?? 'M' }}
                        @endif
                    </div>
                    <div style="min-width:0;flex:1;">
                        <strong>{{ $comment['user']['name'] ?? 'Member' }}</strong>
                        <span class="ce-meta">{{ $comment['created_at_human'] ?? '' }}</span>
                        <p>{{ $comment['body'] }}</p>
                    </div>
                    @if($comment['can_delete'] ?? false)
                        <button type="button" class="ce-del" data-ce-delete="{{ $comment['id'] }}">Delete</button>
                    @endif
                </article>
            @empty
                <p class="ce-empty" data-ce-empty>No comments yet. Be the first to comment.</p>
            @endforelse
        </div>
    @endif
</div>

@once
@verbatim
<script>
(function () {
    if (window.__contentEngagementBound) return;
    window.__contentEngagementBound = true;

    function csrf() {
        var tag = document.querySelector('meta[name="csrf-token"]');
        return tag ? tag.getAttribute('content') : '';
    }

    function request(url, method, body) {
        return fetch(url, {
            method: method,
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: body ? JSON.stringify(body) : null
        }).then(function (res) {
            return res.text().then(function (text) {
                var data = {};
                if (text) {
                    try { data = JSON.parse(text); }
                    catch (err) { throw new Error('Could not save.'); }
                }
                if (!res.ok || data.success === false) {
                    var msg = data.message
                        || (data.errors && data.errors.body && data.errors.body[0])
                        || 'Could not save.';
                    throw new Error(msg);
                }
                return data;
            });
        });
    }

    function applySummary(root, summary) {
        if (!summary) return;
        if (typeof summary.likes_count !== 'undefined') {
            root.querySelectorAll('[data-ce-likes-count]').forEach(function (el) { el.textContent = summary.likes_count; });
        }
        if (typeof summary.comments_count !== 'undefined') {
            root.querySelectorAll('[data-ce-comments-count]').forEach(function (el) { el.textContent = summary.comments_count; });
            root.querySelectorAll('[data-ce-comments-word]').forEach(function (el) {
                el.textContent = summary.comments_count === 1 ? 'comment' : 'comments';
            });
        }
        if (typeof summary.reposts_count !== 'undefined') {
            root.querySelectorAll('[data-ce-reposts-count]').forEach(function (el) { el.textContent = summary.reposts_count; });
        }
        var likeBtn = root.querySelector('[data-ce-like]');
        if (likeBtn && typeof summary.liked !== 'undefined') {
            likeBtn.classList.toggle('is-on', !!summary.liked);
            likeBtn.setAttribute('aria-pressed', summary.liked ? 'true' : 'false');
            var icon = likeBtn.querySelector('i');
            var label = likeBtn.querySelector('[data-ce-like-label]');
            if (icon) icon.className = (summary.liked ? 'fas' : 'far') + ' fa-heart';
            if (label) label.textContent = summary.liked ? 'Liked' : 'Like';
        }
        var repostBtn = root.querySelector('[data-ce-repost]');
        if (repostBtn && typeof summary.reposted !== 'undefined') {
            repostBtn.classList.toggle('is-on', !!summary.reposted);
            repostBtn.setAttribute('aria-pressed', summary.reposted ? 'true' : 'false');
            var repostLabel = repostBtn.querySelector('[data-ce-repost-label]');
            if (repostLabel) repostLabel.textContent = summary.reposted ? 'Reposted' : 'Repost';
        }
    }

    function commentNode(comment) {
        var article = document.createElement('article');
        article.className = 'ce-item';
        article.setAttribute('data-ce-item', comment.id);
        var avatar = document.createElement('div');
        avatar.className = 'ce-avatar';
        if (comment.user.avatar_url) {
            var img = document.createElement('img');
            img.src = comment.user.avatar_url;
            img.alt = '';
            avatar.appendChild(img);
        } else {
            avatar.textContent = comment.user.initials || 'M';
        }
        var body = document.createElement('div');
        body.style.minWidth = '0';
        body.style.flex = '1';
        body.innerHTML = '<strong></strong><span class="ce-meta"></span><p></p>';
        body.querySelector('strong').textContent = comment.user.name || 'Member';
        body.querySelector('.ce-meta').textContent = comment.created_at_human || 'Just now';
        body.querySelector('p').textContent = comment.body;
        article.appendChild(avatar);
        article.appendChild(body);
        if (comment.can_delete) {
            var del = document.createElement('button');
            del.type = 'button';
            del.className = 'ce-del';
            del.setAttribute('data-ce-delete', comment.id);
            del.textContent = 'Delete';
            article.appendChild(del);
        }
        return article;
    }

    document.addEventListener('click', function (e) {
        var likeBtn = e.target.closest('[data-ce-like]');
        if (likeBtn) {
            var root = likeBtn.closest('[data-ce-root]');
            if (!root) return;
            likeBtn.disabled = true;
            request(root.getAttribute('data-like-url'), 'POST')
                .then(function (data) { applySummary(root, data.data); })
                .catch(function (err) { alert(err.message); })
                .finally(function () { likeBtn.disabled = false; });
            return;
        }

        var repostBtn = e.target.closest('[data-ce-repost]');
        if (repostBtn) {
            var repostRoot = repostBtn.closest('[data-ce-root]');
            var repostUrl = repostRoot && repostRoot.getAttribute('data-repost-url');
            if (!repostRoot || !repostUrl) return;
            repostBtn.disabled = true;
            request(repostUrl, 'POST')
                .then(function (data) { applySummary(repostRoot, data.data); })
                .catch(function (err) { alert(err.message); })
                .finally(function () { repostBtn.disabled = false; });
            return;
        }

        var delBtn = e.target.closest('[data-ce-delete]');
        if (!delBtn) return;
        var root = delBtn.closest('[data-ce-root]');
        if (!root || !confirm('Delete this comment?')) return;
        var url = root.getAttribute('data-delete-template').replace('__ID__', delBtn.getAttribute('data-ce-delete'));
        request(url, 'DELETE')
            .then(function (data) {
                var item = delBtn.closest('[data-ce-item]');
                if (item) item.remove();
                applySummary(root, data.data);
                var list = root.querySelector('[data-ce-list]');
                if (list && !list.querySelector('[data-ce-item]')) {
                    var empty = document.createElement('p');
                    empty.className = 'ce-empty';
                    empty.setAttribute('data-ce-empty', '');
                    empty.textContent = 'No comments yet. Be the first to comment.';
                    list.appendChild(empty);
                }
            })
            .catch(function (err) { alert(err.message); });
    });

    document.addEventListener('submit', function (e) {
        var form = e.target.closest('[data-ce-form]');
        if (!form) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        var root = form.closest('[data-ce-root]');
        var field = form.querySelector('textarea');
        var body = field.value.trim();
        if (!body) return;
        var button = form.querySelector('[data-ce-submit], button[type="submit"]');
        var original = button ? button.innerHTML : '';
        if (button) {
            button.disabled = true;
            button.textContent = 'Posting…';
        }
        request(root.getAttribute('data-comment-url'), 'POST', { body: body })
            .then(function (data) {
                field.value = '';
                var list = root.querySelector('[data-ce-list]');
                var empty = list && list.querySelector('[data-ce-empty]');
                if (empty) empty.remove();
                if (list && data.data && data.data.comment) {
                    list.prepend(commentNode(data.data.comment));
                }
                applySummary(root, data.data && data.data.summary);
            })
            .catch(function (err) { alert(err.message); })
            .finally(function () {
                if (!button) return;
                button.disabled = false;
                button.innerHTML = original || 'Post comment';
            });
    }, true);
})();
</script>
@endverbatim
@endonce
@endif
