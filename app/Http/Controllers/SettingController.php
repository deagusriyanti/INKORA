<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\ReminderSetting;
use App\Models\User;
use App\Services\FeatureGateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View|RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }

        $company = CompanySetting::firstOrCreate(
            ['id' => 1],
            ['company_name' => 'Inkora Digital Printing']
        );

        /** @var User $currentUser */
        $currentUser = Auth::user();
        $users = $currentUser->isOwner() ? User::orderBy('id')->get() : collect();
        $reminderSettings = FeatureGateService::allows('billing_reminders')
            ? ReminderSetting::orderBy('channel')->orderBy('reminder_days')->get()
            : collect();

        return view('settings.index', compact('company', 'users', 'reminderSettings'));
    }

    public function updateCompany(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();

        $validated = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'invoice_footer_note' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'company_name.required' => 'Nama usaha wajib diisi.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
        ]);

        $company = CompanySetting::firstOrCreate(['id' => 1]);

        if ($request->hasFile('logo')) {
            if ($company->logo && Storage::disk('public')->exists($company->logo)) {
                Storage::disk('public')->delete($company->logo);
            }
            $validated['logo'] = $request->file('logo')->store('logos', 'public');
        }

        $company->update($validated);
        $this->logActivity('settings', 'Memperbarui profil usaha perusahaan.');

        return back()->with('success', 'Profil usaha berhasil diperbarui.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['owner', 'staff'])],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        $this->logActivity('settings', "Menambahkan akun pengguna baru: {$user->name} ({$user->role}).");

        return back()->with('success', 'Akun pengguna baru berhasil ditambahkan.');
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $this->logActivity('settings', "Mengubah status aktif akun {$user->email}.");

        return back()->with('success', 'Status akun pengguna berhasil diperbarui.');
    }

    public function storeReminderSetting(Request $request): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();
        FeatureGateService::ensure('billing_reminders');

        $validated = $this->validateReminderSetting($request);
        $validated['is_active'] = $request->boolean('is_active');

        ReminderSetting::create($validated);
        $this->logActivity('settings', 'Menambahkan pengaturan notifikasi tagihan.');

        return back()->with('success', 'Pengaturan notifikasi berhasil ditambahkan.');
    }

    public function updateReminderSetting(Request $request, ReminderSetting $reminderSetting): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();
        FeatureGateService::ensure('billing_reminders');

        $validated = $this->validateReminderSetting($request, $reminderSetting);
        $validated['is_active'] = $request->boolean('is_active');

        $reminderSetting->update($validated);
        $this->logActivity('settings', 'Memperbarui pengaturan notifikasi tagihan.');

        return back()->with('success', 'Pengaturan notifikasi berhasil diperbarui.');
    }

    public function destroyReminderSetting(ReminderSetting $reminderSetting): RedirectResponse
    {
        if ($redirect = $this->requireAuth()) {
            return $redirect;
        }
        $this->requireOwner();
        FeatureGateService::ensure('billing_reminders');

        $reminderSetting->delete();
        $this->logActivity('settings', 'Menghapus pengaturan notifikasi tagihan.');

        return back()->with('success', 'Pengaturan notifikasi berhasil dihapus.');
    }

    private function validateReminderSetting(Request $request, ?ReminderSetting $reminderSetting = null): array
    {
        $uniqueDays = Rule::unique('reminder_settings', 'reminder_days')
            ->where(fn ($query) => $query->where('channel', $request->input('channel')));

        if ($reminderSetting) {
            $uniqueDays->ignore($reminderSetting->id);
        }

        return $request->validate([
            'channel' => ['required', Rule::in(['email', 'whatsapp'])],
            'reminder_days' => ['required', 'integer', 'between:-30,30', $uniqueDays],
            'subject' => ['nullable', 'required_if:channel,email', 'string', 'max:255'],
            'message_template' => ['required', 'string', 'max:2000'],
            'is_active' => ['sometimes', 'boolean'],
        ], [
            'reminder_days.unique' => 'Jadwal untuk kanal dan jumlah hari tersebut sudah tersedia.',
            'message_template.required' => 'Template pesan wajib diisi.',
        ]);
    }
}
