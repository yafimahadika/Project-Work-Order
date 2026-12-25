<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Role;
use App\Models\ServiceType;
use App\Models\Technician;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function customers(Request $request): View
    {
        $this->allow($request, ['administrator', 'dispatcher', 'supervisor']);
        $search = trim((string) $request->query('search', ''));
        $query = Customer::withCount('workOrders')->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%$search%")->orWhere('customer_code', 'like', "%$search%")->orWhere('service_number', 'like', "%$search%")->orWhere('phone', 'like', "%$search%")->orWhere('city', 'like', "%$search%")))->orderBy('name');
        return $this->table($request, 'customers', 'Pelanggan', 'Data pelanggan dan lokasi layanan yang tersimpan.', $query->paginate(10)->withQueryString(), [
            ['name' => 'customer_code', 'label' => 'Kode'], ['name' => 'service_number', 'label' => 'ID Layanan'], ['name' => 'name', 'label' => 'Nama'], ['name' => 'phone', 'label' => 'Telepon'], ['name' => 'city', 'label' => 'Kota'], ['name' => 'work_orders_count', 'label' => 'Total WO'], ['name' => 'status', 'label' => 'Status'],
        ], [
            ['name' => 'name', 'label' => 'Nama pelanggan', 'required' => true], ['name' => 'service_number', 'label' => 'Nomor pelanggan / ID layanan'], ['name' => 'phone', 'label' => 'Nomor telepon'], ['name' => 'email', 'label' => 'Email', 'type' => 'email'], ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'required' => true], ['name' => 'city', 'label' => 'Kota'], ['name' => 'region', 'label' => 'Provinsi / wilayah'], ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['active' => 'Aktif', 'inactive' => 'Nonaktif']], ['name' => 'notes', 'label' => 'Catatan', 'type' => 'textarea'],
        ], $search);
    }

    public function saveCustomer(Request $request): RedirectResponse
    {
        $this->allow($request, ['administrator', 'dispatcher']);
        $id = $request->integer('id');
        $data = $request->validate(['id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:255'], 'service_number' => ['nullable', 'string', 'max:80', Rule::unique('customers', 'service_number')->ignore($id)], 'phone' => ['nullable', 'string', 'max:30'], 'email' => ['nullable', 'email', 'max:255'], 'address' => ['required', 'string', 'max:2000'], 'city' => ['nullable', 'string', 'max:100'], 'region' => ['nullable', 'string', 'max:100'], 'status' => ['required', 'in:active,inactive'], 'notes' => ['nullable', 'string', 'max:2000']]);
        unset($data['id']);
        if ($id) Customer::findOrFail($id)->update($data);
        else { $customer = Customer::create($data + ['customer_code' => 'TMP-'.Str::uuid()]); $customer->update(['customer_code' => 'CUS-'.str_pad((string) $customer->id, 6, '0', STR_PAD_LEFT)]); }
        return back()->with('success', $id ? 'Data pelanggan diperbarui.' : 'Pelanggan berhasil ditambahkan.');
    }

    public function destroyCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $this->allow($request, ['administrator']);
        if ($customer->workOrders()->exists()) {
            $customer->update(['status' => 'inactive']);
            return back()->with('success', 'Pelanggan memiliki riwayat Work Order, jadi akses layanannya dinonaktifkan agar riwayat tetap utuh.');
        }

        $customer->delete();
        return back()->with('success', 'Data pelanggan berhasil dihapus dari daftar aktif.');
    }

    public function technicians(Request $request): View
    {
        $this->allow($request, ['administrator', 'dispatcher', 'supervisor']);
        $search = trim((string) $request->query('search', ''));
        $query = Technician::with('user')->withCount(['assignments', 'assignments as active_assignments_count' => fn ($q) => $q->whereNull('finished_at')->whereIn('status', ['assigned', 'accepted', 'in_progress'])])->when($search !== '', fn ($q) => $q->where(fn ($s) => $s->where('employee_code', 'like', "%$search%")->orWhere('service_area', 'like', "%$search%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%"))))->orderBy('employee_code');
        return $this->table($request, 'technicians', 'Data Teknisi', 'Kelola akun teknisi, area layanan, dan ketersediaannya.', $query->paginate(10)->withQueryString(), [
            ['name' => 'employee_code', 'label' => 'Kode'], ['name' => 'name', 'label' => 'Nama'], ['name' => 'email', 'label' => 'Email'], ['name' => 'service_area', 'label' => 'Area layanan'], ['name' => 'availability', 'label' => 'Ketersediaan'], ['name' => 'assignments_count', 'label' => 'Penugasan'],
        ], [
            ['name' => 'name', 'label' => 'Nama teknisi', 'required' => true], ['name' => 'email', 'label' => 'Email login', 'type' => 'email', 'required' => true], ['name' => 'phone', 'label' => 'Nomor telepon'], ['name' => 'password', 'label' => 'Kata sandi awal', 'type' => 'password', 'create_only' => true, 'required' => true], ['name' => 'service_area', 'label' => 'Area layanan'], ['name' => 'availability', 'label' => 'Ketersediaan', 'type' => 'select', 'options' => ['available' => 'Tersedia', 'busy' => 'Sedang bertugas', 'leave' => 'Tidak bertugas']],
        ], $search);
    }

    public function saveTechnician(Request $request): RedirectResponse
    {
        $this->allow($request, ['administrator', 'dispatcher']);
        $id = $request->integer('id');
        $technician = $id ? Technician::with('user')->findOrFail($id) : null;
        $data = $request->validate(['id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($technician?->user_id)], 'phone' => ['nullable', 'string', 'max:30'], 'password' => [$id ? 'nullable' : 'required', 'string', 'min:12'], 'service_area' => ['nullable', 'string', 'max:120'], 'availability' => ['required', 'in:available,busy,leave']]);
        if ($technician) {
            $technician->user->update(array_filter(['name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => ! empty($data['password']) ? Hash::make($data['password']) : null], fn ($v) => $v !== null));
            $technician->update(['service_area' => $data['service_area'] ?? null, 'availability' => $data['availability']]);
        } else {
            $role = Role::where('name', 'technician')->firstOrFail();
            $user = User::create(['role_id' => $role->id, 'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null, 'password' => $data['password'], 'is_active' => true]);
            Technician::create(['user_id' => $user->id, 'employee_code' => 'TMP-'.Str::uuid(), 'service_area' => $data['service_area'] ?? null, 'availability' => $data['availability']]);
            $user->technicianProfile->update(['employee_code' => 'TKN-'.str_pad((string) $user->technicianProfile->id, 5, '0', STR_PAD_LEFT)]);
        }
        return back()->with('success', $id ? 'Data teknisi diperbarui.' : 'Akun teknisi berhasil dibuat.');
    }

    public function deactivateTechnician(Request $request, Technician $technician): RedirectResponse
    {
        $this->allow($request, ['administrator']);
        $hasActiveAssignment = $technician->assignments()
            ->whereNull('finished_at')
            ->whereIn('status', ['assigned', 'accepted', 'in_progress'])
            ->exists();
        abort_if($hasActiveAssignment, 422, 'Teknisi masih memiliki Work Order aktif. Alihkan penugasan terlebih dahulu.');

        $technician->user()->update(['is_active' => false]);
        $technician->update(['availability' => 'leave']);
        return back()->with('success', 'Akun teknisi dinonaktifkan. Riwayat penugasannya tetap tersimpan.');
    }

    public function services(Request $request): View
    {
        $this->allow($request, ['administrator', 'dispatcher', 'supervisor']);
        $search = trim((string) $request->query('search', ''));
        $types = ServiceType::withCount(['workOrders' => fn ($q) => $q])->when($search !== '', fn ($q) => $q->where('name', 'like', "%$search%"))->orderBy('name')->paginate(10)->withQueryString();
        return $this->table($request, 'services', 'Jenis Pekerjaan', 'Kelola kategori layanan yang digunakan saat membuat Work Order.', $types, [
            ['name' => 'name', 'label' => 'Jenis pekerjaan'], ['name' => 'description', 'label' => 'Keterangan'], ['name' => 'work_orders_count', 'label' => 'Work Order'], ['name' => 'is_active_label', 'label' => 'Status'],
        ], [
            ['name' => 'name', 'label' => 'Nama jenis pekerjaan', 'required' => true], ['name' => 'description', 'label' => 'Keterangan', 'type' => 'textarea'], ['name' => 'is_active', 'label' => 'Status', 'type' => 'select', 'options' => ['1' => 'Aktif', '0' => 'Nonaktif']],
        ], $search);
    }

    public function saveService(Request $request): RedirectResponse
    {
        $this->allow($request, ['administrator']);
        $id = $request->integer('id');
        $data = $request->validate(['id' => ['nullable', 'integer'], 'name' => ['required', 'string', 'max:100', Rule::unique('service_types', 'name')->ignore($id)], 'description' => ['nullable', 'string', 'max:2000'], 'is_active' => ['required', 'boolean']]);
        if ($id) ServiceType::findOrFail($id)->update($data); else ServiceType::create($data);
        return back()->with('success', $id ? 'Jenis pekerjaan diperbarui.' : 'Jenis pekerjaan ditambahkan.');
    }

    public function destroyService(Request $request, ServiceType $serviceType): RedirectResponse
    {
        $this->allow($request, ['administrator']);
        if ($serviceType->workOrders()->exists()) {
            $serviceType->update(['is_active' => false]);
            return back()->with('success', 'Jenis pekerjaan sudah dipakai Work Order, jadi dinonaktifkan agar data riwayat tetap konsisten.');
        }

        $serviceType->delete();
        return back()->with('success', 'Jenis pekerjaan berhasil dihapus.');
    }

    public function reports(Request $request): View
    {
        $this->allow($request, ['administrator', 'dispatcher', 'supervisor']);
        $start = $request->query('start') ?: now()->startOfMonth()->toDateString();
        $end = $request->query('end') ?: now()->toDateString();
        validator(['start' => $start, 'end' => $end], ['start' => ['required', 'date'], 'end' => ['required', 'date', 'after_or_equal:start']])->validate();
        $query = WorkOrder::with(['customer', 'activeAssignment.technician.user'])->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);
        if ($request->filled('status') && in_array($request->status, ['pending_assignment','assigned','scheduled','in_progress','pending_verification','completed','delayed','cancelled'], true)) $query->where('status', $request->status);
        $orders = $query->orderByDesc('created_at')->paginate(15)->withQueryString();
        $base = WorkOrder::whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);
        return view('operations.reports', ['orders' => $orders, 'start' => $start, 'end' => $end, 'status' => $request->query('status', ''), 'total' => (clone $base)->count(), 'completed' => (clone $base)->where('status', 'completed')->count(), 'active' => (clone $base)->whereIn('status', ['assigned','scheduled','in_progress'])->count(), 'pending' => (clone $base)->where('status', 'pending_assignment')->count()]);
    }

    public function exportReports(Request $request)
    {
        $this->allow($request, ['administrator', 'dispatcher', 'supervisor']);
        $start = $request->query('start') ?: now()->startOfMonth()->toDateString(); $end = $request->query('end') ?: now()->toDateString();
        validator(['start' => $start, 'end' => $end], ['start' => ['required', 'date'], 'end' => ['required', 'date', 'after_or_equal:start']])->validate();
        $exportQuery = WorkOrder::with(['customer', 'activeAssignment.technician.user'])->whereDate('created_at', '>=', $start)->whereDate('created_at', '<=', $end);
        if ($request->filled('status') && in_array($request->status, ['pending_assignment','assigned','scheduled','in_progress','pending_verification','completed','delayed','cancelled'], true)) $exportQuery->where('status', $request->status);
        $orders = $exportQuery->orderBy('created_at')->get();
        return response()->streamDownload(function () use ($orders) { $out = fopen('php://output', 'w'); fputcsv($out, ['Nomor WO','Pelanggan','Pekerjaan','Jenis','Sumber laporan','Teknisi','Status','Jadwal','Dibuat']); foreach ($orders as $wo) fputcsv($out, [$wo->wo_number,$wo->customer->name,$wo->title,$wo->work_type,$wo->source_channel_label,$wo->activeAssignment?->technician?->user?->name ?? '-', $wo->status_label,$wo->scheduled_at?->format('Y-m-d H:i') ?? '',$wo->created_at->format('Y-m-d H:i')]); fclose($out); }, 'laporan-work-order-'.$start.'-sampai-'.$end.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function settings(Request $request): View
    {
        return view('operations.settings');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required','string','max:255'], 'email' => ['required','email','max:255',Rule::unique('users','email')->ignore($request->user()->id)], 'phone' => ['nullable','string','max:30'], 'current_password' => ['required_with:password','current_password'], 'password' => ['nullable','string','min:12','confirmed','different:current_password','required_with:current_password']]);
        if (!empty($data['password'])) { unset($data['current_password']); $request->user()->update($data); }
        else $request->user()->update(collect($data)->only(['name','email','phone'])->all());
        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    private function table(Request $request, string $module, string $title, string $description, $items, array $columns, array $fields, string $search): View
    {
        $role = $request->user()->role->name;
        $canManage = in_array($role, ['administrator', 'dispatcher'], true) && ($module !== 'services' || $role === 'administrator');
        $canDelete = $role === 'administrator' && in_array($module, ['customers', 'technicians', 'services'], true);
        $rows = $items->getCollection()->map(function ($record) use ($module, $fields) {
            $values = [];
            foreach ($fields as $field) {
                $name = $field['name'];
                if ($name === 'name' && $module === 'technicians') $values[$name] = $record->user->name;
                elseif ($name === 'email' && $module === 'technicians') $values[$name] = $record->user->email;
                elseif ($name === 'phone' && $module === 'technicians') $values[$name] = $record->user->phone;
                else $values[$name] = $record->{$name} ?? '';
            }
            foreach ($record->getAttributes() as $key => $value) $values[$key] ??= $value;
            if ($module === 'technicians') { $values['name'] = $record->user->name; $values['email'] = $record->user->email; $values['phone'] = $record->user->phone; }
            $record->is_active_label = ($record->is_active ?? false) ? 'Aktif' : 'Nonaktif';
            return ['record' => $record, 'values' => $values];
        });
        return view('operations.table', compact('module','title','description','items','columns','fields','search','canManage','canDelete','rows'));
    }

    private function allow(Request $request, array $roles): void
    {
        abort_unless(in_array($request->user()->role->name, $roles, true), 403);
    }
}
