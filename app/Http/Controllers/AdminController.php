<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MotorType;
use App\Models\ServiceOrder;
use App\Models\ServicePricelist;
use App\Models\SubMaterialCatalog;
use App\Models\User;
use App\Models\WorkLog;
use Composer\Autoload\ClassLoader;
use Dompdf\Dompdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function motorTypes(): View
    {
        return view('admin.motor-types', ['motorTypes' => MotorType::orderBy('name')->get()]);
    }

    public function updateMotorType(Request $request, MotorType $motorType): RedirectResponse
    {
        $data = $request->validate([
            'service_price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'oil_price' => ['required', 'integer', 'min:0', 'max:100000000'],
        ]);
        $motorType->update($data);

        return back()->with('success', 'Biaya tipe motor diperbarui.');
    }

    public function customers(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $customers = User::where('role', 'customer')->whereHas('customerOrders')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $filter) => $filter
                ->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")))
            ->withCount('customerOrders')->withMax('customerOrders', 'created_at')
            ->orderByDesc('customer_orders_max_created_at')->paginate(20)->withQueryString();

        return view('admin.customers', compact('customers', 'search'));
    }

    public function customer(User $customer): View
    {
        abort_unless($customer->role === 'customer' && $customer->customerOrders()->exists(), 404);
        $orders = $customer->customerOrders()->with(['vehicle', 'invoice', 'freeServiceClaim.motorType'])->latest('id')->paginate(15);
        $vehicles = $customer->vehicles()->with(['freeServiceClaims.serviceOrder', 'freeServiceClaims.motorType', 'serviceOrders'])->orderBy('plate_number')->get();
        $number = preg_replace('/^0/', '62', $customer->whatsappNumber());
        $links = [];
        if ($number) {
            foreach ([
                'Klaim servis gratis' => 'Silakan cek kilometer kendaraan Anda untuk klaim servis gratis berkala. Hubungi kami untuk mengecek kelayakan dan jadwal.',
                'Jadwal servis berikutnya' => 'Kami ingin mengingatkan jadwal servis berkala berikutnya. Kapan Anda ingin datang ke bengkel?',
            ] as $label => $message) {
                $links[$label] = 'https://wa.me/'.$number.'?text='.rawurlencode("Halo {$customer->name}, kami dari Bengkel Jomoto. ".$message);
            }
        }

        return view('admin.customer', compact('customer', 'orders', 'links', 'vehicles'));
    }

    public function updateContact(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->role === 'customer' && $customer->customerOrders()->exists(), 404);
        $data = $request->validate([
            'phone' => ['required', 'regex:/^\+?[0-9][0-9 ()-]{6,30}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'regex:/^\+?[0-9][0-9 ()-]{6,30}$/'],
        ]);
        $customer->update($data);

        return back()->with('success', 'Kontak bengkel diperbarui.');
    }

    public function workOrder(ServiceOrder $serviceOrder): View
    {
        $order = $serviceOrder->load(['customer', 'vehicle', 'sa', 'technician', 'inspection', 'items', 'serviceAdditions', 'invoice', 'workLogs']);

        return view('admin.work-order', compact('order'));
    }

    public function downloadInvoice(ServiceOrder $serviceOrder): Response
    {
        $invoice = $serviceOrder->invoice()->firstOrFail();
        $serviceOrder->load(['customer', 'vehicle', 'items', 'sa', 'technician']);
        $invoice->setRelation('serviceOrder', $serviceOrder);
        $html = view('invoices.print', ['invoice' => $invoice, 'pdf' => true])->render();
        $autoload = base_path('../jomotocenter.com/vendor/composer/autoload_psr4.php');
        if (! class_exists(Dompdf::class) && is_file($autoload)) {
            $loader = new ClassLoader;
            $namespaces = require $autoload;
            foreach (['Dompdf\\', 'FontLib\\', 'Svg\\', 'Masterminds\\', 'Sabberworm\\CSS\\'] as $prefix) {
                if (isset($namespaces[$prefix])) {
                    $loader->addPsr4($prefix, $namespaces[$prefix]);
                }
            }
            $loader->addClassMap(['Dompdf\\Cpdf' => dirname($autoload, 2).'/dompdf/dompdf/lib/Cpdf.php']);
            $loader->register();
        }
        if (! class_exists(Dompdf::class)) {
            return response($html, 200, ['Content-Disposition' => 'attachment; filename="invoice-'.$invoice->id.'.html"']);
        }
        $pdf = new Dompdf;
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="invoice-'.$invoice->id.'.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function index(): View
    {
        $paidRevenue = Invoice::where('payment_status', 'paid')->sum('grand_total');

        $stats = [
            'orders' => ServiceOrder::count(),
            'active' => ServiceOrder::whereIn('status', ['draft', 'inspected', 'waiting_approval', 'approved', 'working'])->count(),
            'revenue' => (int) $paidRevenue,
            'unpaid' => Invoice::where('payment_status', 'unpaid')->sum('grand_total'),
            'technicians' => User::where('role', 'teknisi')->count(),
            'customers' => User::where('role', 'customer')->count(),
            'pricelists' => ServicePricelist::count(),
            'submaterials' => SubMaterialCatalog::count(),
        ];

        $recentOrders = ServiceOrder::with(['customer', 'vehicle', 'technician', 'invoice'])
            ->orderByDesc('id')
            ->paginate(12);

        $pricelists = ServicePricelist::orderBy('category')->orderBy('service_name')->get();
        $subMaterials = SubMaterialCatalog::orderBy('name')->get();
        $technicians = User::where('role', 'teknisi')->withCount('technicianOrders')->orderBy('name')->get();

        return view('admin.dashboard', compact('stats', 'recentOrders', 'pricelists', 'subMaterials', 'technicians'));
    }

    public function pricelist(Request $request): View
    {
        $category = $request->query('category', 'all');
        $search = trim((string) $request->query('q', ''));

        $pricelists = ServicePricelist::query()
            ->when($category !== 'all', fn ($query) => $query->where('category', $category))
            ->when($search !== '', fn ($query) => $query->where('service_name', 'like', "%{$search}%"))
            ->orderBy('category')
            ->orderBy('service_name')
            ->get();

        $categories = ServicePricelist::select('category')->distinct()->pluck('category')->all();

        return view('admin.pricelist', compact('pricelists', 'category', 'search', 'categories'));
    }

    public function subMaterials(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $subMaterials = SubMaterialCatalog::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        return view('admin.sub-materials', compact('subMaterials', 'search'));
    }

    public function reports(Request $request): View
    {
        $period = $request->query('period', 'all');
        abort_unless(in_array($period, ['all', 'month', 'today'], true), 404);

        $invoices = Invoice::query()->where('payment_status', 'paid');
        $this->applyPeriod($invoices, $period, 'paid_at');
        $revenue = [
            'total' => (int) (clone $invoices)->sum('grand_total'),
            'services' => (int) (clone $invoices)->sum('total_services'),
            'spareparts' => (int) (clone $invoices)->sum('total_spareparts'),
            'submaterials' => (int) (clone $invoices)->sum('total_submaterials'),
        ];
        $paymentTotals = (clone $invoices)->selectRaw('payment_method, SUM(grand_total) as total')
            ->groupBy('payment_method')->pluck('total', 'payment_method');
        $payments = collect(['qris', 'cash', 'transfer'])->map(fn (string $method): array => [
            'method' => strtoupper($method),
            'total' => (int) ($paymentTotals[$method] ?? 0),
        ]);

        $completedOrders = ServiceOrder::query()->whereNotNull('actual_completion');
        $this->applyPeriod($completedOrders, $period, 'actual_completion');
        $completedByTechnician = (clone $completedOrders)->selectRaw('technician_id, COUNT(*) as total')
            ->groupBy('technician_id')->pluck('total', 'technician_id');
        $workLogs = WorkLog::query()->whereNotNull('stopped_at');
        $this->applyPeriod($workLogs, $period, 'started_at');
        $durationsByOrder = $workLogs->selectRaw('service_order_id, SUM(duration_seconds) as duration_seconds')
            ->groupBy('service_order_id');
        $averageDurations = ServiceOrder::query()
            ->joinSub($durationsByOrder, 'work_durations', fn ($join) => $join->on('service_orders.id', '=', 'work_durations.service_order_id'))
            ->whereNotNull('service_orders.technician_id')
            ->selectRaw('service_orders.technician_id, AVG(work_durations.duration_seconds) as average_seconds')
            ->groupBy('service_orders.technician_id')->pluck('average_seconds', 'service_orders.technician_id');
        $technicians = User::query()->where('role', 'teknisi')->orderBy('name')->get()
            ->map(fn (User $technician): array => [
                'name' => $technician->name,
                'units' => (int) ($completedByTechnician[$technician->id] ?? 0),
                'average_minutes' => (int) round(($averageDurations[$technician->id] ?? 0) / 60),
            ]);

        return view('admin.reports', compact('period', 'revenue', 'payments', 'technicians'));
    }

    private function applyPeriod(Builder $query, string $period, string $column): void
    {
        if ($period === 'today') {
            $query->whereDate($column, today());
        } elseif ($period === 'month') {
            $query->whereYear($column, now()->year)->whereMonth($column, now()->month);
        }
    }

    public function storePricelist(Request $request)
    {
        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'price_p' => ['nullable', 'integer', 'min:0'],
            'price_s' => ['nullable', 'integer', 'min:0'],
            'price_g' => ['nullable', 'integer', 'min:0'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        $priceP = $data['price_p'] ?? 0;
        $priceS = $data['price_s'] ?? 0;
        $priceG = $data['price_g'] ?? 0;

        $data['price_p'] = $priceP;
        $data['price_s'] = $priceS;
        $data['price_g'] = $priceG;

        $data['price'] = $data['price'] ?: max($priceP, $priceS, $priceG, 0);

        ServicePricelist::create($data);

        return redirect()->route('admin.pricelist')->with('success', 'Layanan pricelist baru berhasil ditambahkan.');
    }

    public function updatePricelist(Request $request, ServicePricelist $pricelist)
    {
        $data = $request->validate([
            'service_name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50'],
            'price_p' => ['nullable', 'integer', 'min:0'],
            'price_s' => ['nullable', 'integer', 'min:0'],
            'price_g' => ['nullable', 'integer', 'min:0'],
            'price' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $priceP = $data['price_p'] ?? 0;
        $priceS = $data['price_s'] ?? 0;
        $priceG = $data['price_g'] ?? 0;

        $data['price_p'] = $priceP;
        $data['price_s'] = $priceS;
        $data['price_g'] = $priceG;

        $data['price'] = $data['price'] ?: max($priceP, $priceS, $priceG, 0);

        $pricelist->update($data);

        return redirect()->route('admin.pricelist')->with('success', 'Layanan pricelist berhasil diperbarui.');
    }

    public function destroyPricelist(ServicePricelist $pricelist)
    {
        $name = $pricelist->service_name;
        $pricelist->delete();

        return redirect()->route('admin.pricelist')->with('success', "Layanan {$name} berhasil dihapus.");
    }

    public function storeSubMaterial(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        SubMaterialCatalog::create($data);

        return redirect()->route('admin.subMaterials')->with('success', 'Sub-material baru berhasil ditambahkan.');
    }

    public function updateSubMaterial(Request $request, SubMaterialCatalog $subMaterial)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'default_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $subMaterial->update($data);

        return redirect()->route('admin.subMaterials')->with('success', 'Sub-material berhasil diperbarui.');
    }

    public function destroySubMaterial(SubMaterialCatalog $subMaterial)
    {
        $name = $subMaterial->name;
        $subMaterial->delete();

        return redirect()->route('admin.subMaterials')->with('success', "Sub-material {$name} berhasil dihapus.");
    }

    public function users(Request $request): View|RedirectResponse
    {
        if (config('auth.global_accounts') && config('auth.global_accounts_url')) {
            return redirect()->away(config('auth.global_accounts_url'));
        }

        $role = $request->query('role', 'all');
        $search = trim((string) $request->query('q', ''));

        $roles = [
            'admin' => 'Admin / Supervisor',
            'sa' => 'Sales Adviser',
            'teknisi' => 'Teknisi / Mekanik',
            'customer' => 'Customer / Pelanggan',
        ];

        $users = User::query()
            ->when($role !== 'all', fn ($query) => $query->where('role', $role))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount(['customerOrders', 'technicianOrders', 'saOrders', 'vehicles'])
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $roleCounts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role')
            ->all();

        return view('admin.users', compact('users', 'roles', 'role', 'search', 'roleCounts'));
    }

    public function storeUser(Request $request)
    {
        if (config('auth.global_accounts')) {
            return back()->withErrors(['account' => 'Kelola akun melalui JOMOTO GLOBAL.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'role' => ['required', 'in:admin,sa,teknisi,customer'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $data['password'] = bcrypt($data['password']);

        User::create($data);

        return redirect()->route('admin.users')->with('success', "User {$data['name']} dengan role {$data['role']} berhasil ditambahkan.");
    }

    public function updateUser(Request $request, User $user)
    {
        if (config('auth.global_accounts')) {
            return back()->withErrors(['account' => 'Kelola akun melalui JOMOTO GLOBAL.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:1000'],
            'role' => ['required', 'in:admin,sa,teknisi,customer'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if (filled($data['password'] ?? null)) {
            $data['password'] = bcrypt($data['password']);
        } else {
            unset($data['password']);
        }

        // Prevent admin from accidentally demoting themselves if they are the logged in admin
        if ($user->id === auth()->id() && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'Anda tidak dapat mengubah role akun admin Anda sendiri saat sedang login.']);
        }

        $user->update($data);

        return redirect()->route('admin.users')->with('success', "Data dan role user {$user->name} berhasil diperbarui.");
    }

    public function destroyUser(User $user)
    {
        if (config('auth.global_accounts')) {
            return back()->withErrors(['account' => 'Kelola akun melalui JOMOTO GLOBAL.']);
        }

        if ($user->id === auth()->id()) {
            return back()->withErrors(['error' => 'Anda tidak dapat menghapus akun Anda sendiri saat sedang login.']);
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('admin.users')->with('success', "User {$name} berhasil dihapus.");
    }
}
