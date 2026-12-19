@extends('layouts.app')
@section('title', 'Pengaturan')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pengaturan Sistem</h4>
            <p class="text-muted mb-0">Kelola profil perusahaan dan konfigurasi sistem Inkora.</p>
        </div>
        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
            {{ \App\Services\FeatureGateService::gradeLabel() }}
        </span>
    </div>

    <section class="card border-0 shadow-sm rounded-4 mb-4" id="profil-perusahaan">
        <div class="card-body p-4">
            <div class="mb-4">
                <h5 class="fw-bold mb-1">Profil Perusahaan</h5>
                <p class="text-muted small mb-0">Informasi ini digunakan pada navigasi dan dokumen invoice.</p>
            </div>

            @if (auth()->user()->isOwner())
                <form method="POST" action="{{ route('settings.company.update') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="company_name" class="form-label fw-semibold">Nama usaha</label>
                            <input id="company_name" name="company_name" type="text" maxlength="255"
                                class="form-control rounded-3 @error('company_name') is-invalid @enderror"
                                value="{{ old('company_name', $company->company_name) }}" required>
                            @error('company_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Nomor telepon</label>
                            <input id="phone" name="phone" type="text" maxlength="30"
                                class="form-control rounded-3 @error('phone') is-invalid @enderror"
                                value="{{ old('phone', $company->phone) }}">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email perusahaan</label>
                            <input id="email" name="email" type="email" maxlength="255"
                                class="form-control rounded-3 @error('email') is-invalid @enderror"
                                value="{{ old('email', $company->email) }}">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="logo" class="form-label fw-semibold">Logo perusahaan</label>
                            <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png,.webp"
                                class="form-control rounded-3 @error('logo') is-invalid @enderror">
                            <div class="form-text">JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                            @error('logo')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label fw-semibold">Alamat usaha</label>
                            <textarea id="address" name="address" rows="3" class="form-control rounded-3">{{ old('address', $company->address) }}</textarea>
                        </div>
                        <div class="col-12">
                            <label for="invoice_footer_note" class="form-label fw-semibold">Catatan pada invoice</label>
                            <textarea id="invoice_footer_note" name="invoice_footer_note" rows="2" class="form-control rounded-3">{{ old('invoice_footer_note', $company->invoice_footer_note) }}</textarea>
                        </div>
                        @if ($company->logo)
                            <div class="col-12">
                                <img src="{{ asset('storage/' . $company->logo) }}" alt="Logo perusahaan saat ini"
                                    class="rounded border object-fit-contain p-2" style="max-width: 180px; max-height: 100px">
                            </div>
                        @endif
                        <div class="col-12">
                            <button type="submit" class="btn btn-lime px-4 rounded-3 fw-semibold">
                                <i class="bi bi-check2 me-1"></i> Simpan Profil
                            </button>
                        </div>
                    </div>
                </form>
            @else
                <dl class="row mb-0">
                    <dt class="col-sm-3">Nama usaha</dt>
                    <dd class="col-sm-9">{{ $company->company_name }}</dd>
                    <dt class="col-sm-3">Nomor telepon</dt>
                    <dd class="col-sm-9">{{ $company->phone ?: '-' }}</dd>
                    <dt class="col-sm-3">Email</dt>
                    <dd class="col-sm-9">{{ $company->email ?: '-' }}</dd>
                    <dt class="col-sm-3">Alamat</dt>
                    <dd class="col-sm-9">{{ $company->address ?: '-' }}</dd>
                </dl>
                <p class="text-muted small mb-0">Hanya owner yang dapat mengubah profil perusahaan.</p>
            @endif
        </div>
    </section>

    @feature('billing_reminders')
        <section class="card border-0 shadow-sm rounded-4 mb-4" id="pengaturan-notifikasi">
            <div class="card-body p-4">
                <div class="mb-3">
                    <h5 class="fw-bold mb-1">Pengaturan Notifikasi</h5>
                    <p class="text-muted small mb-0">Atur kanal, jadwal relatif terhadap jatuh tempo, dan template pengingat.</p>
                </div>

                <div class="alert alert-warning border-0 rounded-3 small">
                    <i class="bi bi-info-circle me-1"></i>
                    Jadwal dan template disimpan sebagai konfigurasi. Pengiriman otomatis belum aktif karena scheduler
                    serta penyedia email/WhatsApp belum dikonfigurasi; kanal WhatsApp tidak mengirim pesan melalui tautan simulasi.
                </div>

                @if (auth()->user()->isOwner())
                    <form method="POST" action="{{ route('settings.notifications.store') }}"
                        class="border rounded-4 p-3 p-md-4 mb-4">
                        @csrf
                        <h6 class="fw-bold mb-3">Tambah jadwal pengingat</h6>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label for="new-channel" class="form-label">Kanal</label>
                                <select id="new-channel" name="channel" class="form-select rounded-3" required>
                                    <option value="email" @selected(old('channel') === 'email')>Email</option>
                                    <option value="whatsapp" @selected(old('channel') === 'whatsapp')>WhatsApp</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="new-reminder-days" class="form-label">Hari dari jatuh tempo</label>
                                <input id="new-reminder-days" name="reminder_days" type="number" min="-30" max="30"
                                    value="{{ old('reminder_days', 3) }}" class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label for="new-subject" class="form-label">Subjek email</label>
                                <input id="new-subject" name="subject" type="text" maxlength="255"
                                    value="{{ old('subject') }}" class="form-control rounded-3">
                            </div>
                            <div class="col-12">
                                <label for="new-message-template" class="form-label">Template pesan</label>
                                <textarea id="new-message-template" name="message_template" rows="3" maxlength="2000"
                                    class="form-control rounded-3" required>{{ old('message_template', 'Halo {nama_pelanggan}, tagihan {no_invoice} sebesar {sisa_tagihan} jatuh tempo pada {tanggal_jatuh_tempo}.') }}</textarea>
                            </div>
                            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                <div>
                                    <input type="hidden" name="is_active" value="0">
                                    <div class="form-check">
                                        <input id="new-is-active" class="form-check-input" type="checkbox" name="is_active"
                                            value="1" checked>
                                        <label class="form-check-label" for="new-is-active">Aktifkan konfigurasi jadwal</label>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-lime px-4 rounded-3 fw-semibold">
                                    <i class="bi bi-plus-lg me-1"></i> Tambah Jadwal
                                </button>
                            </div>
                        </div>
                        <div class="form-text mt-2">Angka positif = hari sebelum jatuh tempo, 0 = hari jatuh tempo, angka negatif = hari setelah jatuh tempo.</div>
                    </form>

                    <div class="d-flex flex-column gap-3">
                        @forelse ($reminderSettings as $reminderSetting)
                            <div class="border rounded-4 p-3 p-md-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <h6 class="fw-bold mb-0">
                                        {{ $reminderSetting->channel === 'whatsapp' ? 'WhatsApp' : 'Email' }}
                                        &middot;
                                        @if ($reminderSetting->reminder_days > 0)
                                            {{ $reminderSetting->reminder_days }} hari sebelum jatuh tempo
                                        @elseif ($reminderSetting->reminder_days < 0)
                                            {{ abs($reminderSetting->reminder_days) }} hari setelah jatuh tempo
                                        @else
                                            Pada hari jatuh tempo
                                        @endif
                                    </h6>
                                    <span class="badge rounded-pill {{ $reminderSetting->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                        {{ $reminderSetting->is_active ? 'Aktif di konfigurasi' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <div class="row g-3">
                                    <div class="col-lg-9">
                                        <form method="POST" action="{{ route('settings.notifications.update', $reminderSetting) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-3">
                                                <div class="col-md-4">
                                                    <label for="channel-{{ $reminderSetting->id }}" class="form-label">Kanal</label>
                                                    <select id="channel-{{ $reminderSetting->id }}" name="channel"
                                                        class="form-select rounded-3" required>
                                                        <option value="email" @selected($reminderSetting->channel === 'email')>Email</option>
                                                        <option value="whatsapp" @selected($reminderSetting->channel === 'whatsapp')>WhatsApp</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4">
                                                    <label for="days-{{ $reminderSetting->id }}" class="form-label">Hari dari jatuh tempo</label>
                                                    <input id="days-{{ $reminderSetting->id }}" name="reminder_days" type="number"
                                                        min="-30" max="30" value="{{ $reminderSetting->reminder_days }}"
                                                        class="form-control rounded-3" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label for="subject-{{ $reminderSetting->id }}" class="form-label">Subjek email</label>
                                                    <input id="subject-{{ $reminderSetting->id }}" name="subject" type="text"
                                                        maxlength="255" value="{{ $reminderSetting->subject }}"
                                                        class="form-control rounded-3">
                                                </div>
                                                <div class="col-12">
                                                    <label for="message-{{ $reminderSetting->id }}" class="form-label">Template pesan</label>
                                                    <textarea id="message-{{ $reminderSetting->id }}" name="message_template" rows="3"
                                                        maxlength="2000" class="form-control rounded-3" required>{{ $reminderSetting->message_template }}</textarea>
                                                </div>
                                                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3">
                                                    <div>
                                                        <input type="hidden" name="is_active" value="0">
                                                        <div class="form-check">
                                                            <input id="active-{{ $reminderSetting->id }}" class="form-check-input"
                                                                type="checkbox" name="is_active" value="1"
                                                                @checked($reminderSetting->is_active)>
                                                            <label class="form-check-label" for="active-{{ $reminderSetting->id }}">
                                                                Aktifkan konfigurasi jadwal
                                                            </label>
                                                        </div>
                                                    </div>
                                                    <button type="submit" class="btn btn-dark rounded-3 px-4">
                                                        Simpan Perubahan
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                    <div class="col-lg-3 d-flex align-items-end">
                                        <form method="POST" action="{{ route('settings.notifications.destroy', $reminderSetting) }}"
                                            class="w-100" onsubmit="return confirm('Hapus konfigurasi pengingat ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger rounded-3 w-100">
                                                <i class="bi bi-trash me-1"></i> Hapus Jadwal
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted border rounded-4 py-4">
                                Belum ada jadwal notifikasi. Tambahkan jadwal di atas.
                            </div>
                        @endforelse
                    </div>
                @else
                    <p class="text-muted mb-0">Hanya owner yang dapat mengubah pengaturan notifikasi.</p>
                @endif
            </div>
        </section>
    @endfeature

    @if (auth()->user()->isOwner())
        <section class="card border-0 shadow-sm rounded-4" id="akun-admin">
            <div class="card-body p-4">
                <div class="mb-4">
                    <h5 class="fw-bold mb-1">Akun Admin</h5>
                    <p class="text-muted small mb-0">Kelola akun owner dan staf yang dapat mengakses aplikasi.</p>
                </div>
                <form method="POST" action="{{ route('settings.users.store') }}" class="border rounded-4 p-3 p-md-4 mb-4">
                    @csrf
                    <div class="row g-3 align-items-end">
                        <div class="col-md-3">
                            <label for="user-name" class="form-label">Nama</label>
                            <input id="user-name" name="name" type="text" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-3">
                            <label for="user-email" class="form-label">Email</label>
                            <input id="user-email" name="email" type="email" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-3">
                            <label for="user-password" class="form-label">Kata sandi awal</label>
                            <input id="user-password" name="password" type="password" minlength="8"
                                class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-2">
                            <label for="user-role" class="form-label">Peran</label>
                            <select id="user-role" name="role" class="form-select rounded-3" required>
                                <option value="staff">Staf</option>
                                <option value="owner">Owner</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-lime rounded-3 w-100" aria-label="Tambah akun">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                        </div>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>Peran</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td class="fw-semibold">{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $user->isOwner() ? 'Owner' : 'Staf' }}</td>
                                    <td>
                                        <span class="badge rounded-pill {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        @if ($user->id !== auth()->id())
                                            <form method="POST" action="{{ route('settings.users.toggle', $user) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-light border rounded-3">
                                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">Akun Anda</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif
@endsection
