<x-layouts.app>
    <div class="max-w-3xl mx-auto py-10">
        <h1 class="text-2xl font-bold mb-6">
            Assign Role to {{ $user->name }}
        </h1>

        {{-- Success message --}}
        @if(session('success'))
            <div class="p-4 mb-4 text-white bg-green-500 rounded-lg">
                {{ session('success') }}
            </div>
        @endif

        {{-- Validation errors --}}
        @if($errors->any())
            <div class="p-4 mb-4 text-white bg-red-500 rounded-lg">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Role assignment form --}}
        <form
            action="{{ route('superadmin.assign-role', $user->id) }}"
            method="POST"
            class="bg-white p-6 rounded-lg shadow-md"
        >
            @csrf

            <div class="mb-4">
                <label for="role" class="block text-gray-700 font-medium mb-2">
                    Select Role:
                </label>

                <select
                    name="role"
                    id="role"
                    required
                    class="w-full px-3 py-2 border border-gray-300 rounded focus:outline-none focus:ring focus:border-blue-500"
                >
                    @foreach(\App\Models\User::ROLES as $role)
                        @if($role !== 'guest')
                            <option value="{{ $role }}" {{ $user->role === $role ? 'selected' : '' }}>
                                {{ \App\Models\User::formatRoleLabel($role) }}
                            </option>
                        @endif
                    @endforeach
                </select>
            </div>

            <button
                type="submit"
                class="px-4 py-2 bg-blue-500 text-dark rounded hover:bg-blue-600 transition "
            >
                Assign Role
            </button>
        </form>
    </div>
</x-layouts.app>
