    <form method="POST" action="{{ route('admin.accounts.store') }}">
        @csrf
        <input type="hidden" name="_account_form" value="create">
        <div class="form-grid">
            <div><label for="first_name">First Name</label><input id="first_name" name="first_name" value="{{ old('first_name') }}" required>@error('first_name')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label for="last_name">Last Name</label><input id="last_name" name="last_name" value="{{ old('last_name') }}" required>@error('last_name')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required>@error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
            <div>
                <label for="role">Role</label>
                @if(auth()->user()->isSuperAdmin())
                    <select id="role" name="role" required>
                        <option value="employee" @selected(old('role', 'employee') === 'employee')>Employee</option>
                        <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                    </select>
                @else
                    <input id="role" value="Employee" readonly aria-readonly="true">
                @endif
            </div>
        </div>
        @error('role')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <div class="account-note"><strong>A temporary password is generated for you.</strong><p>It will appear once after you create the account. Give it to the account holder, who will choose their own password when they first sign in.</p></div>
        <div class="form-actions"><button type="submit">Create Account</button></div>
    </form>
