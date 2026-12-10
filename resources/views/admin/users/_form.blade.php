@php
    $editing = isset($user) && $user !== null;
    $isSelf = $editing && $user->id === auth()->id();
    $selectedRole = old('role', $editing ? $user->role : \App\Models\User::ROLE_CUSTOMER);
@endphp

<div class="panel">
    <div class="panel-heading">
        <h3>{{ $editing ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru' }}</h3>
    </div>

    <form action="{{ $editing ? route('admin.users.update', $user) : route('admin.users.store') }}"
          method="POST"
          autocomplete="off">
        @csrf

        @if ($editing)
            @method('PUT')
        @endif

        <div class="form-grid">
            <div class="field wide">
                <label for="name">Nama Lengkap *</label>
                <input id="name" name="name" type="text" maxlength="255"
                       value="{{ old('name', $editing ? $user->name : '') }}"
                       placeholder="Masukkan nama lengkap" required>
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" maxlength="255"
                       value="{{ old('email', $editing ? $user->email : '') }}"
                       placeholder="nama@email.com" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="role">Role *</label>
                <select id="role" name="role" @disabled($isSelf) required>
                    @foreach (\App\Models\User::ROLE_LABELS as $key => $label)
                        <option value="{{ $key }}" @selected($selectedRole === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($isSelf)
                    <span class="field-hint">Role akunmu sendiri tidak dapat diubah agar kamu tidak kehilangan akses Admin.</span>
                @endif
                @error('role') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password">Password {{ $editing ? '' : '*' }}</label>
                <input id="password" name="password" type="password" minlength="8"
                       autocomplete="new-password"
                       placeholder="{{ $editing ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' }}"
                       @required(! $editing)>
                @if ($editing)
                    <span class="field-hint">Isi hanya jika ingin mengganti password pengguna ini.</span>
                @endif
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>

            <div class="field">
                <label for="password_confirmation">Konfirmasi Password {{ $editing ? '' : '*' }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" minlength="8"
                       autocomplete="new-password" placeholder="Ulangi password"
                       @required(! $editing)>
            </div>

            @php
                $currentActive = old('is_active', $editing ? $user->is_active : true);
            @endphp

            <div class="field wide">
                <label style="display:flex;align-items:center;gap:10px;cursor:pointer">
                    <input type="checkbox" name="is_active" value="1"
                        style="width:auto;min-height:0"
                        @checked($currentActive)
                        @disabled($isSelf)>
                    <span>Akun aktif</span>
                </label>

                @if ($isSelf)
                    <span class="field-hint">Akunmu sendiri tidak dapat dinonaktifkan agar kamu tidak kehilangan akses Admin.</span>
                @else
                    <span class="field-hint">Hilangkan centang untuk menonaktifkan akun. Pengguna tidak bisa login dan sesinya akan diakhiri.</span>
                @endif

                @error('is_active') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-light"
               href="{{ $editing ? route('admin.users.show', $user) : route('admin.users.index') }}">Batal</a>
            <button type="submit" class="btn">{{ $editing ? 'Simpan Perubahan' : 'Tambah Pengguna' }}</button>
        </div>
    </form>
</div>