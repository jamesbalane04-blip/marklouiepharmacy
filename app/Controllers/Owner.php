<?php

namespace App\Controllers;

use App\Models\InventoryItemModel;
use App\Models\BranchModel;
use App\Models\ProductModel;
use App\Models\SupplierModel;
use App\Models\UserModel;
use App\Libraries\InventoryReceivingService;
use App\Libraries\DuplicateStockInSubmissionException;
use App\Libraries\BranchTransferService;
use App\Libraries\AccessControl;
use App\Libraries\BeginningBalanceService;
use App\Libraries\DuplicateBeginningBalanceException;
use App\Libraries\DuplicateSaleTransactionException;
use App\Libraries\OwnerSalesManagementService;
use App\Libraries\SaleException;
use App\Libraries\SalesService;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\Files\UploadedFile;

class Owner extends BaseController
{
    private const CREATABLE_ROLES = ['admin', 'staff', 'owner'];
    private const ASSIGNABLE_ROLES = ['admin', 'staff'];

    public function index()
    {
        $access = new AccessControl();
        $currentUser = $access->currentUser();
        if ($currentUser === null || ! in_array($currentUser['role'], ['owner', 'admin', 'purchaser', 'staff'], true)) {
            return redirect()->to('/');
        }

        helper('form');

        $isOwner = $currentUser['role'] === 'owner';
        $isAdmin = $currentUser['role'] === 'admin';
        $canManageSuppliers = $isOwner || $isAdmin;
        $canManageInventory = $access->canManageInventory($currentUser);
        $canAddInventory = $access->canAddInventory($currentUser);
        $canRecordStockMovements = $access->canRecordStockMovements($currentUser);
        $canRecordSales = $access->canRecordSales($currentUser);
        $canViewRoles = $isOwner;
        $userModel = new UserModel();
        $users = $isOwner ? $userModel->orderBy('created_at', 'DESC')->findAll() : [];
        $branchIds = $access->branchIds($currentUser);
        if ($branchIds === []) {
            return redirect()->to('/')->with('error', 'No branch is assigned to this account. Contact the Owner.');
        }
        $branchesQuery = (new BranchModel())->orderBy('name', 'ASC');
        $branches = $isOwner
            ? $branchesQuery->findAll()
            : $branchesQuery->whereIn('id', $branchIds)->findAll();
        $inventoryProducts = db_connect()->table('inventory_items AS i')
            ->select('i.*, b.name AS branch_name')
            ->join('branches AS b', 'b.id = i.branch_id')
            ->whereIn('i.branch_id', $branchIds)
            ->where('i.archived_at', null)
            ->orderBy('b.name', 'ASC')
            ->orderBy('i.generics_name', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResultArray();
        $branchModel = new BranchModel();
        $defaultBranch = $branchModel->orderBy('id', 'ASC')->first();
        $currentBranchId = $access->currentBranchId($currentUser);
        $currentBranch = $currentBranchId === null ? null : $branchModel->find($currentBranchId);
        if ($currentBranch === null) {
            return redirect()->to('/')->with('error', 'No branch is available for this account.');
        }
        $stockInSourceBranches = $branchModel->orderBy('name', 'ASC')->findAll();
        $stockInItems = array_values(array_filter(
            $inventoryProducts,
            static fn (array $item): bool => (int) $item['branch_id'] === (int) $currentBranch['id']
        ));
        $transferItems = array_values(array_filter(
            $inventoryProducts,
            static fn (array $item): bool => (int) $item['branch_id'] === (int) $currentBranch['id']
                && (int) $item['quantity'] > 0
        ));
        $businessDate = $this->businessDate();
        $beginningBalance = $canRecordSales
            ? db_connect()->table('beginning_balances AS bb')
                ->select('bb.*, u.first_name AS staff_first_name, u.username AS staff_username')
                ->join('users AS u', 'u.id = bb.staff_id', 'left')
                ->where('bb.branch_id', $currentBranch['id'])
                ->where('bb.business_date', $businessDate)
                ->get()
                ->getRowArray()
            : null;
        $salesService = $canRecordSales ? new SalesService() : null;
        $runningSalesTotal = $salesService !== null
            ? $salesService->runningSalesTotal(
                (int) $currentBranch['id'],
                $businessDate,
                (string) ($beginningBalance['beginning_balance'] ?? '0.00')
            )
            : '0.00';
        $canViewGcashDetails = $isOwner || $isAdmin;
        $gcashReceived = $canViewGcashDetails && $salesService !== null
            ? $salesService->gcashReceived((int) $currentBranch['id'], $businessDate)
            : ['total' => '0.00', 'transactions' => []];
        $salesManagementBranchCards = [];
        if ($canViewGcashDetails && $salesService !== null) {
            $branchBeginningBalances = db_connect()->table('beginning_balances')
                ->whereIn('branch_id', $branchIds)
                ->where('business_date', $businessDate)
                ->get()
                ->getResultArray();
            $beginningBalancesByBranch = [];
            foreach ($branchBeginningBalances as $branchBeginningBalance) {
                $beginningBalancesByBranch[(int) $branchBeginningBalance['branch_id']] = $branchBeginningBalance;
            }

            foreach ($branches as $branch) {
                $branchId = (int) $branch['id'];
                $branchBeginningBalance = $beginningBalancesByBranch[$branchId]['beginning_balance'] ?? null;
                $salesManagementBranchCards[] = [
                    'id' => $branchId,
                    'name' => (string) $branch['name'],
                    'beginning_balance' => $branchBeginningBalance,
                    'running_total' => $salesService->runningSalesTotal(
                        $branchId,
                        $businessDate,
                        $branchBeginningBalance === null ? '0.00' : (string) $branchBeginningBalance
                    ),
                ];
            }
        }

        $branchNames = array_column($branchModel->findAll(), 'name', 'id');
        $assignments = db_connect()->table('user_branch_assignments AS uba')
            ->select('uba.user_id, uba.branch_id, b.name')
            ->join('branches AS b', 'b.id = uba.branch_id')
            ->get()
            ->getResultArray();
        $userBranches = [];
        foreach ($assignments as $assignment) {
            $userBranches[(int) $assignment['user_id']][] = $assignment['name'];
        }
        foreach ($users as &$user) {
            $user['branch_ids'] = array_map(
                'intval',
                array_column(
                    array_filter($assignments, static fn (array $assignment): bool => (int) $assignment['user_id'] === (int) $user['id']),
                    'branch_id'
                )
            );
            $user['branch_name'] = $user['role'] === 'owner'
                ? 'All branches'
                : implode(', ', $userBranches[(int) $user['id']] ?? [$branchNames[$user['branch_id']] ?? 'Unknown branch']);
        }
        unset($user);
        $defaultBranch = $isOwner ? (new BranchModel())->orderBy('id', 'ASC')->first() : null;

        if ($isOwner) {
            $roleCounts = array_count_values(array_column($users, 'role'));
            $totalUsers = count($users);
        } else {
            $roleCounts = [];
            $totalUsers = 0;
        }

        $suppliers = [];
        if ($canManageSuppliers) {
            $suppliers = (new SupplierModel())->orderBy('name', 'ASC')->findAll();
            $supplierFiles = db_connect()->table('supplier_files AS sf')
                ->select(
                    "sf.*, COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS uploaded_by_name",
                    false
                )
                ->join('users AS u', 'u.id = sf.uploaded_by', 'left')
                ->orderBy('sf.supplier_id', 'ASC')
                ->orderBy('sf.version', 'DESC')
                ->get()
                ->getResultArray();
            $filesBySupplier = [];
            foreach ($supplierFiles as $supplierFile) {
                $filesBySupplier[(int) $supplierFile['supplier_id']][] = $supplierFile;
            }
            foreach ($suppliers as &$supplier) {
                $supplier['files'] = $filesBySupplier[(int) $supplier['id']] ?? [];
            }
            unset($supplier);
        } else {
            $suppliers = [];
        }

        $branchTransfers = [];
        if ($isOwner || $isAdmin) {
            $branchTransfers = db_connect()->table('branch_transfers AS bt')
                ->select(
                    "bt.*, sb.name AS source_branch_name, db.name AS destination_branch_name, i.brand_name, i.generics_name, i.strength_dosage, i.batch_number, i.expiry, "
                    . "COALESCE(NULLIF(TRIM(requester.first_name), ''), requester.username, 'Deleted account') AS requester_name, "
                    . "COALESCE(NULLIF(TRIM(owner_approver.first_name), ''), owner_approver.username, 'Deleted account') AS owner_approver_name, "
                    . "COALESCE(NULLIF(TRIM(admin_approver.first_name), ''), admin_approver.username, 'Deleted account') AS admin_approver_name, "
                    . "COALESCE(NULLIF(TRIM(ready_user.first_name), ''), ready_user.username, 'Deleted account') AS ready_for_delivery_name",
                    false
                )
                ->join('branches AS sb', 'sb.id = bt.source_branch_id')
                ->join('branches AS db', 'db.id = bt.destination_branch_id', 'left')
                ->join('inventory_items AS i', 'i.id = bt.inventory_item_id', 'left')
                ->join('users AS requester', 'requester.id = bt.requested_by', 'left')
                ->join('users AS owner_approver', 'owner_approver.id = bt.owner_approved_by', 'left')
                ->join('users AS admin_approver', 'admin_approver.id = bt.admin_approved_by', 'left')
                ->join('users AS ready_user', 'ready_user.id = bt.ready_for_delivery_by', 'left')
                ->where('bt.source_branch_id', $currentBranch['id'])
                ->orderBy('bt.created_at', 'DESC')
                ->orderBy('bt.id', 'DESC')
                ->get(100)
                ->getResultArray();
        }

        $sales = $canRecordSales
            ? $salesService->transactionsForBusinessDate(
                (int) $currentBranch['id'],
                $businessDate,
                $currentUser['role'] === 'staff' ? (int) $currentUser['id'] : null
            )
            : [];

        return view('owner_dashboard', [
            'users'      => $users,
            'branches'   => $branches,
            'stockInSourceBranches' => $stockInSourceBranches,
            'defaultBranchId' => $defaultBranch['id'] ?? null,
            'currentBranch' => $currentBranch,
            'inventoryItems' => (new InventoryItemModel())->where('branch_id', $currentBranch['id'])->where('archived_at', null)->orderBy('generics_name', 'ASC')->findAll(),
            'saleItems' => $canRecordSales
                ? db_connect()->table('inventory_items')
                    ->where('branch_id', $currentBranch['id'])
                    ->where('archived_at', null)
                    ->where('quantity >', 0)
                    ->groupStart()
                        ->where('expiry', null)
                        ->orWhere('expiry >', $businessDate)
                    ->groupEnd()
                    ->orderBy('generics_name', 'ASC')
                    ->orderBy('brand_name', 'ASC')
                    ->orderBy('strength_dosage', 'ASC')
                    ->orderBy('batch_number', 'ASC')
                    ->get()
                    ->getResultArray()
                : [],
            'businessDate' => $businessDate,
            'beginningBalance' => $beginningBalance,
            'runningSalesTotal' => $runningSalesTotal,
            'canViewGcashDetails' => $canViewGcashDetails,
            'gcashReceived' => $gcashReceived,
            'salesManagementBranchCards' => $salesManagementBranchCards,
            'sales' => $sales,
            'stockInItems' => $stockInItems,
            'transferItems' => $transferItems,
            'branchTransfers' => $branchTransfers,
            'products' => $this->productsForBranch((int) $currentBranch['id'], $isOwner),
            'roleCounts' => $roleCounts,
            'totalUsers' => $totalUsers,
            'isOwner'    => $isOwner,
            'isAdmin'    => $isAdmin,
            'canManageInventory' => $canManageInventory,
            'canAddInventory' => $canAddInventory,
            'canRecordStockMovements' => $canRecordStockMovements,
            'canRecordSales' => $canRecordSales,
            'canViewRoles' => $canViewRoles,
            'canManageSuppliers' => $canManageSuppliers,
            'suppliers' => $suppliers,
            'currentUser' => $currentUser,
            'needsDisplayName' => trim((string) ($currentUser['first_name'] ?? '')) === '',
            'reopenBranchEditId' => (int) (session()->getFlashdata('reopen_branch_edit_id') ?? 0),
            'reopenBranchCreate' => (bool) session()->getFlashdata('reopen_branch_create'),
            'errors'     => session()->getFlashdata('errors') ?? [],
            'profileErrors' => session()->getFlashdata('profileErrors') ?? [],
            'passwordErrors' => session()->getFlashdata('passwordErrors') ?? [],
            'error'      => session()->getFlashdata('error'),
            'success'    => session()->getFlashdata('success'),
            'roles'      => self::ASSIGNABLE_ROLES,
            'creatableRoles' => self::CREATABLE_ROLES,
            'branchIds'  => $branchIds,
            'auditLogs'  => $isOwner ? (new \App\Models\AuditLogModel())->select(
                "audit_logs.*, COALESCE(NULLIF(TRIM(users.first_name), ''), users.username, 'System') AS actor_display_name",
                false
            )
                ->join('users', 'users.id = audit_logs.actor_id', 'left')
                ->orderBy('audit_logs.created_at', 'DESC')->findAll(100) : [],
            'transactions' => db_connect()->table('inventory_transactions AS t')
                ->select(
                    "t.*, i.generics_name, i.brand_name, COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS actor_display_name",
                    false
                )
                ->join('inventory_items AS i', 'i.id = t.inventory_item_id')
                ->join('users AS u', 'u.id = t.actor_id', 'left')
                ->where('t.branch_id', $currentBranch['id'])
                ->orderBy('t.created_at', 'DESC')->get(100)->getResultArray(),
            'stockInTransactions' => db_connect()->table('inventory_transactions AS t')
                ->select(
                    "t.*, i.generics_name, i.brand_name, COALESCE(NULLIF(TRIM(u.first_name), ''), u.username, 'Deleted account') AS actor_display_name",
                    false
                )
                ->join('inventory_items AS i', 'i.id = t.inventory_item_id')
                ->join('users AS u', 'u.id = t.actor_id', 'left')
                ->where('t.branch_id', $currentBranch['id'])
                ->where('t.movement_type', 'in')
                ->where('t.received_at IS NOT NULL', null, false)
                ->orderBy('t.received_at', 'DESC')
                ->orderBy('t.created_at', 'DESC')
                ->get(100)
                ->getResultArray(),
            'reportSummary' => $this->branchReportSummary((int) $currentBranch['id']),
            'inventoryErrors' => session()->getFlashdata('inventoryErrors') ?? [],
            'productErrors' => session()->getFlashdata('productErrors') ?? [],
            'stockInErrors' => session()->getFlashdata('stockInErrors') ?? [],
            'stockInSubmissionToken' => bin2hex(random_bytes(32)),
            'transferSubmissionToken' => bin2hex(random_bytes(32)),
            'reopenTransferDialog' => (bool) session()->getFlashdata('reopen_transfer_dialog'),
        ]);
    }

    public function createSupplier()
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $this->supplierDashboardUrl($user);
        if (! $this->validate([
            'name' => 'required|max_length[120]',
            'status' => 'required|in_list[Active,Inactive]',
        ])) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a supplier name and valid status.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a supplier name.');
        }

        $supplierModel = new SupplierModel();
        if ($supplierModel->where('name', $name)->first() !== null) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'A supplier with that name already exists.');
        }

        try {
            $supplierId = $supplierModel->insert([
                'name' => $name,
                'label' => 'Supplier',
                'status' => (string) $this->request->getPost('status'),
                'created_by' => (int) $user['id'],
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Supplier creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The supplier could not be created. Please try again.');
        }

        if ($supplierId === false) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The supplier could not be created. Please try again.');
        }

        (new AccessControl())->log('supplier.created', 'supplier', (int) $supplierId, ['name' => $name]);

        return redirect()->to($dashboardUrl)->with('success', 'Supplier added.');
    }

    public function updateSupplier(int $supplierId)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $this->supplierDashboardUrl($user);
        $supplierModel = new SupplierModel();
        $supplier = $supplierModel->find($supplierId);
        if ($supplier === null) {
            return redirect()->to($dashboardUrl)->with('error', 'Supplier not found.');
        }
        if (! $this->validate([
            'name' => 'required|max_length[120]',
            'status' => 'required|in_list[Active,Inactive]',
        ])) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a supplier name and valid status.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a supplier name.');
        }

        try {
            $updated = $supplierModel->update($supplierId, [
                'name' => $name,
                'status' => (string) $this->request->getPost('status'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Supplier update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The supplier could not be updated. Please try again.');
        }

        if ($updated === false) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The supplier could not be updated. Please try again.');
        }

        (new AccessControl())->log('supplier.updated', 'supplier', $supplierId, ['name' => $name]);

        return redirect()->to($dashboardUrl)->with('success', 'Supplier details updated.');
    }

    public function deleteSupplier(int $supplierId)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $this->supplierDashboardUrl($user);
        $supplier = (new SupplierModel())->find($supplierId);
        if ($supplier === null) {
            return redirect()->to($dashboardUrl)->with('error', 'Supplier not found.');
        }

        $db = db_connect();
        $fileRows = $db->table('supplier_files')->where('supplier_id', $supplierId)->get()->getResultArray();
        $db->transBegin();
        try {
            $filesDeleted = $db->table('supplier_files')->where('supplier_id', $supplierId)->delete();
            $supplierDeleted = (new SupplierModel())->delete($supplierId);
            if ($filesDeleted === false || $supplierDeleted === false || $db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to($dashboardUrl)->with('error', 'The supplier could not be deleted. Please try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Supplier deletion failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The supplier could not be deleted. Please try again.');
        }

        $storageCleanupFailed = false;
        foreach ($fileRows as $fileRow) {
            $path = $this->supplierStoredFilePath($supplierId, (string) $fileRow['file_path']);
            if ($path !== null && is_file($path) && ! unlink($path)) {
                $storageCleanupFailed = true;
                log_message('error', 'Could not remove supplier file {path}.', ['path' => $path]);
            }
        }
        (new AccessControl())->log('supplier.deleted', 'supplier', $supplierId, ['name' => $supplier['name']]);
        if ($storageCleanupFailed) {
            return redirect()->to($dashboardUrl)->with('error', 'The supplier was deleted, but some stored file data could not be removed. Contact support.');
        }

        return redirect()->to($dashboardUrl)->with('success', 'Supplier and its uploaded price lists were deleted.');
    }

    public function uploadSupplierFile(int $supplierId)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $this->supplierDashboardUrl($user);
        if ((new SupplierModel())->find($supplierId) === null) {
            return redirect()->to($dashboardUrl)->with('error', 'Supplier not found.');
        }

        $file = $this->request->getFile('supplier_file');
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return redirect()->to($dashboardUrl)->with('error', 'Choose a valid PDF or Excel price list.');
        }

        $extension = strtolower($file->getClientExtension());
        $size = $file->getSize();
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        $signature = file_get_contents($file->getTempName(), false, null, 0, 8);
        $validFile = $size > 0 && $size <= 10 * 1024 * 1024;
        if ($extension === 'pdf') {
            $validFile = $validFile && $mimeType === 'application/pdf' && str_starts_with((string) $signature, '%PDF-');
            $storedMimeType = 'application/pdf';
        } elseif ($extension === 'xlsx') {
            $validFile = $validFile
                && str_starts_with((string) $signature, "PK\x03\x04")
                && in_array($mimeType, [
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'application/zip',
                    'application/x-zip',
                    'application/octet-stream',
                ], true);
            if ($validFile) {
                $archive = new \ZipArchive();
                $archiveOpened = $archive->open($file->getTempName(), \ZipArchive::RDONLY);
                $validFile = $archiveOpened === true
                    && $archive->locateName('[Content_Types].xml') !== false
                    && $archive->locateName('xl/workbook.xml') !== false;
                if ($archiveOpened === true) {
                    $archive->close();
                }
            }
            $storedMimeType = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } elseif ($extension === 'xls') {
            $validFile = $validFile
                && str_starts_with((string) $signature, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")
                && in_array($mimeType, ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'], true);
            $storedMimeType = 'application/vnd.ms-excel';
        } else {
            $validFile = false;
            $storedMimeType = '';
        }

        if (! $validFile) {
            return redirect()->to($dashboardUrl)->with('error', 'Only valid PDF, XLSX, or XLS files up to 10 MB can be uploaded.');
        }

        $supplierDirectory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'suppliers' . DIRECTORY_SEPARATOR . $supplierId;
        if (! is_dir($supplierDirectory) && ! mkdir($supplierDirectory, 0750, true) && ! is_dir($supplierDirectory)) {
            log_message('error', 'Supplier file directory could not be created: {path}', ['path' => $supplierDirectory]);

            return redirect()->to($dashboardUrl)->with('error', 'Supplier file storage is unavailable. Please try again.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        try {
            $file->move($supplierDirectory, $storedName);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Supplier file upload failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The price list could not be uploaded. Please try again.');
        }

        $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $file->getClientName())));
        $originalName = substr((string) $originalName, 0, 255);
        $db = db_connect();
        try {
            $latestVersion = $db->table('supplier_files')
                ->selectMax('version', 'latest_version')
                ->where('supplier_id', $supplierId)
                ->get()
                ->getRowArray();
            $version = (int) ($latestVersion['latest_version'] ?? 0) + 1;
            $inserted = $db->table('supplier_files')->insert([
                'supplier_id' => $supplierId,
                'version' => $version,
                'original_name' => $originalName,
                'file_path' => 'uploads/suppliers/' . $supplierId . '/' . $storedName,
                'file_type' => $storedMimeType,
                'file_size' => $size,
                'uploaded_by' => (int) $user['id'],
                'uploaded_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            $storedPath = $supplierDirectory . DIRECTORY_SEPARATOR . $storedName;
            if (is_file($storedPath)) {
                unlink($storedPath);
            }
            log_message('error', 'Supplier file record creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The price list could not be saved. Please try again.');
        }

        if ($inserted === false) {
            $storedPath = $supplierDirectory . DIRECTORY_SEPARATOR . $storedName;
            if (is_file($storedPath)) {
                unlink($storedPath);
            }

            return redirect()->to($dashboardUrl)->with('error', 'The price list could not be saved. Please try again.');
        }

        (new AccessControl())->log('supplier_file.uploaded', 'supplier', $supplierId, [
            'file_name' => $originalName,
            'version' => $version,
        ]);

        return redirect()->to($dashboardUrl)->with('success', 'Price list uploaded as version ' . $version . '.');
    }

    public function supplierFile(int $supplierId, int $fileId)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $file = db_connect()->table('supplier_files')
            ->where('id', $fileId)
            ->where('supplier_id', $supplierId)
            ->get()
            ->getRowArray();
        $path = $file === null ? null : $this->supplierStoredFilePath($supplierId, (string) $file['file_path']);
        if ($file === null || $path === null || ! is_file($path)) {
            return redirect()->to($this->supplierDashboardUrl($user))->with('error', 'The supplier price list could not be found.');
        }

        if ($file['file_type'] !== 'application/pdf' || $this->request->getGet('download') === '1') {
            return $this->response->download($path, null)->setFileName((string) $file['original_name']);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . str_replace(['"', "\r", "\n"], '', (string) $file['original_name']) . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    public function deleteSupplierFile(int $supplierId, int $fileId)
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $this->supplierDashboardUrl($user);
        $db = db_connect();
        $file = $db->table('supplier_files')
            ->where('id', $fileId)
            ->where('supplier_id', $supplierId)
            ->get()
            ->getRowArray();
        if ($file === null) {
            return redirect()->to($dashboardUrl)->with('error', 'Supplier file not found.');
        }
        try {
            $deleted = $db->table('supplier_files')->where('id', $fileId)->where('supplier_id', $supplierId)->delete();
        } catch (DatabaseException $exception) {
            log_message('error', 'Supplier file record deletion failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The supplier file could not be deleted. Please try again.');
        }
        if ($deleted === false) {
            return redirect()->to($dashboardUrl)->with('error', 'The supplier file could not be deleted. Please try again.');
        }

        $path = $this->supplierStoredFilePath($supplierId, (string) $file['file_path']);
        if ($path !== null && is_file($path) && ! unlink($path)) {
            log_message('error', 'Could not remove supplier file {path}.', ['path' => $path]);
            return redirect()->to($dashboardUrl)->with('error', 'The file record was deleted, but its stored data could not be removed. Contact support.');
        }
        (new AccessControl())->log('supplier_file.deleted', 'supplier', $supplierId, ['file_name' => $file['original_name']]);

        return redirect()->to($dashboardUrl)->with('success', 'Supplier file deleted.');
    }

    private function supplierDashboardUrl(array $user): string
    {
        return (new AccessControl())->dashboardPath((string) $user['role']) . '#suppliers';
    }

    private function supplierStoredFilePath(int $supplierId, string $relativePath): ?string
    {
        $prefix = 'uploads/suppliers/' . $supplierId . '/';
        if (! str_starts_with($relativePath, $prefix)) {
            return null;
        }
        $storedName = substr($relativePath, strlen($prefix));
        if (preg_match('/\A[a-f0-9]{32}\.(?:pdf|xlsx|xls)\z/', $storedName) !== 1) {
            return null;
        }

        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'suppliers'
            . DIRECTORY_SEPARATOR . $supplierId . DIRECTORY_SEPARATOR . $storedName;
    }

    public function updateProfile()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $settingsUrl = $access->dashboardPath($user['role']) . '#settings';
        if (! $this->validate([
            'first_name' => 'required|max_length[50]',
            'username'   => 'required|max_length[254]',
        ])) {
            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('profileErrors', $this->validator->getErrors());
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $currentUsername = strtolower((string) $user['username']);
        if (
            $username === ''
            || ($username !== $currentUsername && preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username) !== 1)
        ) {
            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('profileErrors', ['username' => 'Use 3 to 50 letters, numbers, periods, underscores, or hyphens for your username.']);
        }
        if ($username !== $currentUsername && (new UserModel())->where('username', $username)->first() !== null) {
            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('profileErrors', ['username' => 'That username is already in use.']);
        }

        $firstName = trim((string) $this->request->getPost('first_name'));
        if ($firstName === '' || preg_match('/\A[\p{L}\p{M}][\p{L}\p{M}\' -]*\z/u', $firstName) !== 1) {
            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('profileErrors', ['first_name' => 'Enter a first name using letters, spaces, apostrophes, or hyphens.']);
        }

        try {
            $updated = (new UserModel())->update((int) $user['id'], [
                'first_name' => $firstName,
                'username'   => $username,
            ]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Profile update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('error', 'Your account details could not be updated. Please try again.');
        }

        if ($updated === false) {
            return redirect()->to($settingsUrl)
                ->withInput()
                ->with('error', 'Your account details could not be updated. Please try again.');
        }

        session()->set('username', $username);
        $access->log('account.profile_updated', 'user', (int) $user['id'], [
            'username_changed' => $username !== $currentUsername,
        ]);

        return redirect()->to($settingsUrl)->with('success', 'Your account details were updated.');
    }

    public function changePassword()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $settingsUrl = $access->dashboardPath($user['role']) . '#settings';
        if (! $this->validate([
            'current_password' => 'required|max_length[72]',
            'new_password' => 'required|min_length[12]|max_length[72]|differs[current_password]',
            'password_confirm' => 'required|matches[new_password]',
        ])) {
            return redirect()->to($settingsUrl)
                ->with('passwordErrors', $this->validator->getErrors());
        }

        $currentPassword = (string) $this->request->getPost('current_password');
        if (! password_verify($currentPassword, (string) $user['password_hash'])) {
            return redirect()->to($settingsUrl)
                ->with('passwordErrors', ['current_password' => 'The current password is incorrect.']);
        }

        try {
            $updated = (new UserModel())->update((int) $user['id'], [
                'password_hash' => password_hash((string) $this->request->getPost('new_password'), PASSWORD_DEFAULT),
            ]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Account password change failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($settingsUrl)
                ->with('passwordErrors', ['change' => 'Your password could not be changed. Please try again.']);
        }

        if ($updated === false) {
            return redirect()->to($settingsUrl)
                ->with('passwordErrors', ['change' => 'Your password could not be changed. Please try again.']);
        }

        $access->log('account.password_changed', 'user', (int) $user['id']);

        return redirect()->to($settingsUrl)->with('success', 'Your password was changed.');
    }

    public function createProduct()
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }
        $branchId = $this->inventoryBranchId();
        if ($branchId === null) {
            return redirect()->to('/owner#products')->with('error', 'No valid branch is assigned to this account.');
        }

        $rules = [
            'product_name'  => 'required|max_length[120]',
            'generic_name'  => 'required|max_length[120]',
            'strength'      => 'required|max_length[120]',
            'dosage_form'   => 'required|max_length[80]',
            'category'      => 'required|max_length[80]',
            'product_image' => 'uploaded[product_image]|is_image[product_image]|mime_in[product_image,image/jpeg,image/png,image/webp]|ext_in[product_image,jpg,jpeg,png,webp]|max_size[product_image,2048]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/owner#products')
                ->withInput()
                ->with('productErrors', $this->validator->getErrors());
        }

        $image = $this->request->getFile('product_image');
        if ($image === null || ! $image->isValid()) {
            return redirect()->to('/owner#products')->with('error', 'Choose a valid product image and try again.');
        }

        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            log_message('error', 'Product image directory could not be created: {path}', ['path' => $uploadPath]);

            return redirect()->to('/owner#products')->with('error', 'Product image storage is unavailable. Please try again.');
        }

        $imageName = $image->getRandomName();
        try {
            $image->move($uploadPath, $imageName);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Product image upload failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#products')->with('error', 'The product image could not be uploaded. Please try again.');
        }

        $products = new ProductModel();
        $db = db_connect();
        $db->transBegin();
        try {
            $created = $products->insert([
                'product_name' => trim((string) $this->request->getPost('product_name')),
                'generic_name' => trim((string) $this->request->getPost('generic_name')),
                'strength'     => trim((string) $this->request->getPost('strength')),
                'dosage_form'  => trim((string) $this->request->getPost('dosage_form')),
                'category'     => trim((string) $this->request->getPost('category')),
                'image_path'   => $imageName,
                'created_at'   => date('Y-m-d H:i:s'),
            ]);
            if ($created === false) {
                $db->transRollback();
                $this->removeProductImage($imageName);

                return redirect()->to('/owner#products')->withInput()->with('error', 'The product could not be added. Please try again.');
            }
            $branchIds = session()->get('user_role') === 'owner'
                ? array_map('intval', array_column((new BranchModel())->select('id')->findAll(), 'id'))
                : [$branchId];
            $db->table('product_branch_assignments')->insertBatch(array_map(
                static fn (int $assignedBranchId): array => ['product_id' => (int) $products->getInsertID(), 'branch_id' => $assignedBranchId],
                $branchIds
            ));
            if ($db->transStatus() === false) {
                $db->transRollback();
                $this->removeProductImage($imageName);

                return redirect()->to('/owner#products')->withInput()->with('error', 'The product could not be added. Please try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            $this->removeProductImage($imageName);
            log_message('error', 'Product creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#products')->withInput()->with('error', 'The product could not be added. Please try again.');
        }

        (new AccessControl())->log('product.created', 'product', (int) $products->getInsertID(), ['branch_id' => $branchId]);
        return redirect()->to('/owner#products')->with('success', 'The product was added.');
    }

    public function updateProduct(int $productId)
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }

        if (! $this->canAccessProduct($productId)) {
            return redirect()->to('/owner#products')->with('error', 'The product is not available in the selected branch.');
        }

        $products = new ProductModel();
        $product = $products->find($productId);
        if ($product === null || $product['archived_at'] !== null) {
            return redirect()->to('/owner#products')->with('error', 'The product could not be found.');
        }

        $rules = [
            'product_name' => 'required|max_length[120]',
            'generic_name' => 'required|max_length[120]',
            'strength'     => 'required|max_length[120]',
            'dosage_form'  => 'required|max_length[80]',
            'category'     => 'required|max_length[80]',
        ];
        $image = $this->request->getFile('product_image');
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['product_image'] = 'uploaded[product_image]|is_image[product_image]|mime_in[product_image,image/jpeg,image/png,image/webp]|ext_in[product_image,jpg,jpeg,png,webp]|max_size[product_image,2048]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to('/owner#products')->with('error', 'Check the product details and optional image, then try again.');
        }

        $newImageName = null;
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $image->isValid()) {
                return redirect()->to('/owner#products')->with('error', 'The product image is invalid. Please choose another image.');
            }

            $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
            if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
                log_message('error', 'Product image directory could not be created: {path}', ['path' => $uploadPath]);

                return redirect()->to('/owner#products')->with('error', 'Product image storage is unavailable. Please try again.');
            }

            $newImageName = $image->getRandomName();
            try {
                $image->move($uploadPath, $newImageName);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Product image upload failed: {message}', ['message' => $exception->getMessage()]);

                return redirect()->to('/owner#products')->with('error', 'The product image could not be uploaded. Please try again.');
            }
        }

        $changes = [
            'product_name' => trim((string) $this->request->getPost('product_name')),
            'generic_name' => trim((string) $this->request->getPost('generic_name')),
            'strength'     => trim((string) $this->request->getPost('strength')),
            'dosage_form'  => trim((string) $this->request->getPost('dosage_form')),
            'category'     => trim((string) $this->request->getPost('category')),
        ];
        if ($newImageName !== null) {
            $changes['image_path'] = $newImageName;
        }

        try {
            $updated = $products->update($productId, $changes);
        } catch (DatabaseException $exception) {
            if ($newImageName !== null) {
                $this->removeProductImage($newImageName);
            }
            log_message('error', 'Product update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#products')->with('error', 'The product could not be updated. Please try again.');
        }

        if ($updated === false) {
            if ($newImageName !== null) {
                $this->removeProductImage($newImageName);
            }

            return redirect()->to('/owner#products')->with('error', 'The product could not be updated. Please try again.');
        }
        (new AccessControl())->log('product.updated', 'product', $productId);

        if ($newImageName !== null && ! empty($product['image_path'])) {
            $this->removeProductImage($product['image_path']);
        }

        return redirect()->to('/owner#products')->with('success', 'The product was updated.');
    }

    public function deleteProduct(int $productId)
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $products = new ProductModel();
        $product = $products->find($productId);
        if ($product === null || $product['archived_at'] !== null) {
            return redirect()->to('/owner#products')->with('error', 'The product could not be found.');
        }

        try {
            $deleted = $products->update($productId, ['archived_at' => date('Y-m-d H:i:s')]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Product archive failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#products')->with('error', 'The product could not be archived. Please try again.');
        }

        if ($deleted === false) {
            return redirect()->to('/owner#products')->with('error', 'The product could not be archived. Please try again.');
        }
        (new AccessControl())->log('product.archived', 'product', $productId);

        return redirect()->to('/owner#products')->with('success', 'The product was archived.');
    }

    private function removeProductImage(string $imageName): void
    {
        if (basename($imageName) !== $imageName) {
            log_message('error', 'Refusing to remove product image with invalid path: {path}', ['path' => $imageName]);

            return;
        }

        $imagePath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $imageName;
        if (is_file($imagePath) && ! unlink($imagePath)) {
            log_message('error', 'Product image could not be removed: {path}', ['path' => $imagePath]);
        }
    }

    public function createInventory()
    {
        if (! $this->canAddInventory()) {
            return redirect()->to('/');
        }

        $branchId = $this->inventoryBranchId(true);
        if ($branchId === null) {
            return redirect()->to('/owner#inventory')->with('error', 'No valid branch is assigned to this account.');
        }

        $rules = [
            'generics_name'  => 'permit_empty|max_length[120]',
            'brand_name'     => 'permit_empty|max_length[120]',
            'manufactured_by' => 'permit_empty|max_length[120]',
            'category'       => 'required|in_list[Branded,Generics,Galenicals,Grocery]',
            'strength_dosage' => 'required|max_length[120]',
            'expiry'          => $this->request->getPost('no_expiry') === '1' ? 'permit_empty' : 'required|valid_date[Y-m-d]',
            'no_expiry'       => 'permit_empty|in_list[1]',
            'batch_number'    => 'required|max_length[100]',
            'supplier'        => 'required|max_length[120]',
            'quantity'        => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[4294967295]',
            'cost_price'      => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
            'srp'             => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
        ];
        $image = $this->request->getFile('product_image');
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['product_image'] = 'uploaded[product_image]|is_image[product_image]|mime_in[product_image,image/jpeg,image/png,image/webp]|ext_in[product_image,jpg,jpeg,png,webp]|max_size[product_image,2048]';
        }

        if (! $this->validate($rules)) {
            return redirect()->to('/owner#inventory')
                ->withInput()
                ->with('inventoryErrors', $this->validator->getErrors());
        }

        $imageName = null;
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $imageName = $this->storeInventoryImage($image);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Inventory image upload failed: {message}', ['message' => $exception->getMessage()]);

                return redirect()->to('/owner#inventory')->withInput()->with('inventoryErrors', [$exception->getMessage()]);
            }
        }

        $quantity = (int) $this->request->getPost('quantity');
        $inventoryData = [
            'branch_id'       => $branchId,
            'generics_name'   => $this->optionalInventoryName($this->request->getPost('generics_name')),
            'brand_name'      => trim((string) $this->request->getPost('brand_name')) ?: null,
            'manufactured_by' => trim((string) $this->request->getPost('manufactured_by')) ?: null,
            'category'        => (string) $this->request->getPost('category'),
            'image_path'      => $imageName,
            'strength_dosage' => trim((string) $this->request->getPost('strength_dosage')),
            'expiry'          => $this->request->getPost('no_expiry') === '1' ? null : (string) $this->request->getPost('expiry'),
            'batch_number'    => trim((string) $this->request->getPost('batch_number')),
            'supplier'        => trim((string) $this->request->getPost('supplier')),
            'quantity'        => $quantity,
            'cost_price'      => (string) $this->request->getPost('cost_price'),
            'srp'             => (string) $this->request->getPost('srp'),
            'created_at'      => date('Y-m-d H:i:s'),
        ];
        $db = db_connect();
        $inventoryModel = new InventoryItemModel($db);
        $db->transBegin();
        try {
            $existingBatch = $inventoryModel->findActiveBatch(
                $branchId,
                $inventoryData['generics_name'],
                $inventoryData['brand_name'],
                $inventoryData['manufactured_by'],
                $inventoryData['strength_dosage'],
                $inventoryData['batch_number'],
                $inventoryData['expiry'],
                true
            );
            $createdNewItem = $existingBatch === null;

            if ($createdNewItem) {
                if ($inventoryModel->insert($inventoryData) === false) {
                    throw new \RuntimeException('The inventory item could not be added. Please try again.');
                }
                $inventoryId = (int) $inventoryModel->getInsertID();
            } else {
                $inventoryId = (int) $existingBatch['id'];
                if ((int) $existingBatch['quantity'] > 4294967295 - $quantity) {
                    throw new \RuntimeException('The received quantity would exceed the allowed inventory limit.');
                }
                $updated = $db->query(
                    'UPDATE `inventory_items` SET `quantity` = `quantity` + ?, `cost_price` = ?, `supplier` = ? WHERE `id` = ? AND `quantity` <= ?',
                    [
                        $quantity,
                        $inventoryData['cost_price'],
                        $inventoryData['supplier'],
                        $inventoryId,
                        4294967295 - $quantity,
                    ]
                );
                if ($updated === false || ($quantity > 0 && $db->affectedRows() !== 1)) {
                    throw new \RuntimeException('The inventory quantity could not be updated. Please try again.');
                }
            }
            if ($inventoryId < 1) {
                throw new \RuntimeException('The inventory item could not be identified. Please try again.');
            }

            if ($quantity > 0 && $db->table('inventory_transactions')->insert([
                'inventory_item_id' => $inventoryId,
                'branch_id'         => $branchId,
                'actor_id'          => (int) session()->get('user_id'),
                'movement_type'     => 'in',
                'quantity'          => $quantity,
                'notes'             => $createdNewItem ? 'Initial stock' : 'Additional stock for existing batch',
                'created_at'        => date('Y-m-d H:i:s'),
            ]) === false) {
                throw new \RuntimeException('The inventory movement could not be recorded. Please try again.');
            }

            $auditInserted = $db->table('audit_logs')->insert([
                'actor_id'    => (int) session()->get('user_id'),
                'event_type'  => $createdNewItem ? 'inventory.created' : 'inventory.stock_in',
                'target_type' => 'inventory_item',
                'target_id'   => $inventoryId,
                'details'     => json_encode(
                    $createdNewItem
                        ? ['branch_id' => $branchId, 'initial_quantity' => $quantity]
                        : [
                            'branch_id'    => $branchId,
                            'quantity'     => $quantity,
                            'batch_number' => $inventoryData['batch_number'],
                            'expiry'       => $inventoryData['expiry'],
                        ],
                    JSON_THROW_ON_ERROR
                ),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            if ($auditInserted === false || $db->transStatus() === false) {
                throw new \RuntimeException('The inventory update could not be recorded. Please try again.');
            }

            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            if ($imageName !== null) {
                $this->removeInventoryImageFile($imageName);
            }
            log_message('error', 'Inventory item creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->withInput()->with('error', 'The inventory item could not be added. Please try again.');
        } catch (\RuntimeException $exception) {
            $db->transRollback();
            if ($imageName !== null) {
                $this->removeInventoryImageFile($imageName);
            }

            return redirect()->to('/owner#inventory')->withInput()->with('error', $exception->getMessage());
        }

        if (! $createdNewItem && $imageName !== null) {
            $this->removeInventoryImageFile($imageName);
        }

        return redirect()->to('/owner#inventory')->with(
            'success',
            $createdNewItem ? 'The inventory item was added.' : 'The existing inventory batch was updated with the additional stock.'
        );
    }

    public function updateInventory(int $inventoryId)
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }

        $branchId = $this->inventoryBranchId();
        $inventoryModel = new InventoryItemModel();
        $item = $branchId === null
            ? null
            : $inventoryModel->where('branch_id', $branchId)->where('archived_at', null)->find($inventoryId);
        if ($item === null) {
            return redirect()->to('/owner#inventory')->with('error', 'The inventory item is not available in the selected branch.');
        }

        $rules = [
            'generics_name'   => 'permit_empty|max_length[120]',
            'brand_name'      => 'permit_empty|max_length[120]',
            'manufactured_by' => 'permit_empty|max_length[120]',
            'category'        => 'required|in_list[Branded,Generics,Galenicals,Grocery]',
            'strength_dosage' => 'required|max_length[120]',
            'expiry'          => $this->request->getPost('no_expiry') === '1' ? 'permit_empty' : 'required|valid_date[Y-m-d]',
            'no_expiry'       => 'permit_empty|in_list[1]',
            'batch_number'    => 'required|max_length[100]',
            'supplier'        => 'required|max_length[120]',
            'quantity'        => 'required|integer|greater_than_equal_to[0]|less_than_equal_to[4294967295]',
            'cost_price'      => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
            'srp'             => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
        ];
        $image = $this->request->getFile('product_image');
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['product_image'] = 'uploaded[product_image]|is_image[product_image]|mime_in[product_image,image/jpeg,image/png,image/webp]|ext_in[product_image,jpg,jpeg,png,webp]|max_size[product_image,2048]';
        }
        if (! $this->validate($rules)) {
            return redirect()->to('/owner#inventory')
                ->with('error', 'Check the inventory details and optional image, then try again.');
        }

        $newImageName = null;
        if ($image !== null && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $newImageName = $this->storeInventoryImage($image);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Inventory image upload failed: {message}', ['message' => $exception->getMessage()]);

                return redirect()->to('/owner#inventory')->with('error', $exception->getMessage());
            }
        }

        $changes = [
            'generics_name'   => $this->optionalInventoryName($this->request->getPost('generics_name')),
            'brand_name'      => trim((string) $this->request->getPost('brand_name')) ?: null,
            'manufactured_by' => trim((string) $this->request->getPost('manufactured_by')) ?: null,
            'category'        => (string) $this->request->getPost('category'),
            'strength_dosage' => trim((string) $this->request->getPost('strength_dosage')),
            'expiry'           => $this->request->getPost('no_expiry') === '1' ? null : (string) $this->request->getPost('expiry'),
            'batch_number'    => trim((string) $this->request->getPost('batch_number')),
            'supplier'        => trim((string) $this->request->getPost('supplier')),
            'quantity'        => (int) $this->request->getPost('quantity'),
            'cost_price'      => (string) $this->request->getPost('cost_price'),
            'srp'             => (string) $this->request->getPost('srp'),
        ];
        if ($newImageName !== null) {
            $changes['image_path'] = $newImageName;
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $lockSql = 'SELECT `id`, `quantity` FROM `inventory_items` WHERE `id` = ? AND `branch_id` = ? AND `archived_at` IS NULL';
            if (strtolower($db->DBDriver) === 'mysqli') {
                $lockSql .= ' FOR UPDATE';
            }
            $lockedItem = $db->query($lockSql, [$inventoryId, $branchId])->getRowArray();
            if ($lockedItem === null) {
                $db->transRollback();
                if ($newImageName !== null) {
                    $this->removeInventoryImageFile($newImageName);
                }

                return redirect()->to('/owner#inventory')->with('error', 'The inventory item is no longer available.');
            }

            $previousQuantity = (int) $lockedItem['quantity'];
            $quantityChange = $changes['quantity'] - $previousQuantity;
            if ($inventoryModel->update($inventoryId, $changes) === false) {
                $db->transRollback();
                if ($newImageName !== null) {
                    $this->removeInventoryImageFile($newImageName);
                }

                return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be updated. Please try again.');
            }

            if ($quantityChange !== 0 && $db->table('inventory_transactions')->insert([
                'inventory_item_id' => $inventoryId,
                'branch_id'         => $branchId,
                'actor_id'          => (int) session()->get('user_id'),
                'movement_type'     => $quantityChange > 0 ? 'in' : 'out',
                'quantity'          => abs($quantityChange),
                'notes'             => 'Quantity adjusted from ' . $previousQuantity . ' to ' . $changes['quantity'] . ' via inventory edit.',
                'created_at'        => date('Y-m-d H:i:s'),
            ]) === false) {
                $db->transRollback();
                if ($newImageName !== null) {
                    $this->removeInventoryImageFile($newImageName);
                }

                return redirect()->to('/owner#inventory')->with('error', 'The quantity adjustment could not be recorded. No changes were saved.');
            }

            $db->table('audit_logs')->insert([
                'actor_id'    => (int) session()->get('user_id'),
                'event_type'  => 'inventory.updated',
                'target_type' => 'inventory_item',
                'target_id'   => $inventoryId,
                'details'     => json_encode([
                    'branch_id'        => $branchId,
                    'previous_quantity' => $previousQuantity,
                    'new_quantity'      => $changes['quantity'],
                ], JSON_THROW_ON_ERROR),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                $db->transRollback();
                if ($newImageName !== null) {
                    $this->removeInventoryImageFile($newImageName);
                }

                return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be updated. Please try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            if ($newImageName !== null) {
                $this->removeInventoryImageFile($newImageName);
            }
            log_message('error', 'Inventory item update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be updated. Please try again.');
        }

        if ($newImageName !== null && ! empty($item['image_path']) && ! $this->removeInventoryImageFile((string) $item['image_path'])) {
            return redirect()->to('/owner#inventory')
                ->with('success', 'The inventory item was updated.')
                ->with('error', 'The new image was saved, but the previous image file could not be removed.');
        }

        return redirect()->to('/owner#inventory')->with('success', 'The inventory item was updated.');
    }

    public function deleteInventory(int $inventoryId)
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }

        $branchId = $this->inventoryBranchId();
        $inventoryModel = new InventoryItemModel();
        $item = $branchId === null
            ? null
            : $inventoryModel->where('branch_id', $branchId)->where('archived_at', null)->find($inventoryId);
        if ($item === null) {
            return redirect()->to('/owner#inventory')->with('error', 'The inventory item is not available in the selected branch.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $updated = $inventoryModel->update($inventoryId, ['archived_at' => date('Y-m-d H:i:s')]);
            if ($updated === false) {
                $db->transRollback();

                return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be deleted. Please try again.');
            }

            $db->table('audit_logs')->insert([
                'actor_id'    => (int) session()->get('user_id'),
                'event_type'  => 'inventory.archived',
                'target_type' => 'inventory_item',
                'target_id'   => $inventoryId,
                'details'     => json_encode(['branch_id' => $branchId], JSON_THROW_ON_ERROR),
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be deleted. Please try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Inventory item archive failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->with('error', 'The inventory item could not be deleted. Please try again.');
        }

        return redirect()->to('/owner#inventory')->with('success', 'The inventory item was deleted. Its transaction history was kept.');
    }

    public function updateInventoryImage(int $inventoryId)
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }

        $branchId = $this->inventoryBranchId();
        $inventoryModel = new InventoryItemModel();
        $item = $branchId === null
            ? null
            : $inventoryModel->where('branch_id', $branchId)->where('archived_at', null)->find($inventoryId);
        if ($item === null) {
            return redirect()->to('/owner#inventory')->with('error', 'The inventory item is not available in the selected branch.');
        }

        $rules = [
            'product_image' => 'uploaded[product_image]|is_image[product_image]|mime_in[product_image,image/jpeg,image/png,image/webp]|ext_in[product_image,jpg,jpeg,png,webp]|max_size[product_image,2048]',
        ];
        $image = $this->request->getFile('product_image');
        if (! $this->validate($rules) || $image === null || ! $image->isValid()) {
            return redirect()->to('/owner#inventory')->with('error', 'Choose a valid JPG, PNG, or WebP image up to 2 MB.');
        }

        try {
            $imageName = $this->storeInventoryImage($image);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Inventory image upload failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->with('error', $exception->getMessage());
        }

        try {
            $updated = $inventoryModel->update($inventoryId, ['image_path' => $imageName]);
        } catch (DatabaseException $exception) {
            $this->removeInventoryImageFile($imageName);
            log_message('error', 'Inventory image update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->with('error', 'The inventory image could not be saved. Please try again.');
        }

        if ($updated === false) {
            $this->removeInventoryImageFile($imageName);

            return redirect()->to('/owner#inventory')->with('error', 'The inventory image could not be saved. Please try again.');
        }

        (new AccessControl())->log('inventory.image_updated', 'inventory_item', $inventoryId);
        if (! empty($item['image_path']) && ! $this->removeInventoryImageFile((string) $item['image_path'])) {
            return redirect()->to('/owner#inventory')->with('error', 'The new image was saved, but the previous image file could not be removed.');
        }

        return redirect()->to('/owner#inventory')->with('success', 'The inventory image was saved.');
    }

    public function removeInventoryImage(int $inventoryId)
    {
        if (! $this->canManageInventory()) {
            return redirect()->to('/');
        }

        $branchId = $this->inventoryBranchId();
        $inventoryModel = new InventoryItemModel();
        $item = $branchId === null
            ? null
            : $inventoryModel->where('branch_id', $branchId)->where('archived_at', null)->find($inventoryId);
        if ($item === null || empty($item['image_path'])) {
            return redirect()->to('/owner#inventory')->with('error', 'The inventory image could not be found.');
        }

        try {
            $updated = $inventoryModel->update($inventoryId, ['image_path' => null]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Inventory image removal failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#inventory')->with('error', 'The inventory image could not be removed. Please try again.');
        }

        if ($updated === false) {
            return redirect()->to('/owner#inventory')->with('error', 'The inventory image could not be removed. Please try again.');
        }

        (new AccessControl())->log('inventory.image_removed', 'inventory_item', $inventoryId);
        if (! $this->removeInventoryImageFile((string) $item['image_path'])) {
            return redirect()->to('/owner#inventory')->with('error', 'The image was detached from the item, but its file could not be deleted.');
        }

        return redirect()->to('/owner#inventory')->with('success', 'The inventory image was removed.');
    }

    private function storeInventoryImage(UploadedFile $image): string
    {
        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            log_message('error', 'Inventory image directory could not be created: {path}', ['path' => $uploadPath]);

            throw new \RuntimeException('Inventory image storage is unavailable. Please try again.');
        }

        $imageName = $image->getRandomName();
        try {
            $image->move($uploadPath, $imageName);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Inventory image file could not be moved: {message}', ['message' => $exception->getMessage()]);

            throw new \RuntimeException('The inventory image could not be uploaded. Please try again.', 0, $exception);
        }

        return $imageName;
    }

    private function removeInventoryImageFile(string $imageName): bool
    {
        if ($imageName === '' || basename($imageName) !== $imageName) {
            log_message('error', 'Refusing to remove inventory image with invalid path: {path}', ['path' => $imageName]);

            return false;
        }

        $db = db_connect();
        $inventoryReferences = $db->table('inventory_items')->where('image_path', $imageName)->countAllResults();
        $productReferences = $db->table('products')->where('image_path', $imageName)->countAllResults();
        if ($inventoryReferences > 0 || $productReferences > 0) {
            return true;
        }

        $imagePath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . $imageName;
        if (is_file($imagePath) && ! unlink($imagePath)) {
            log_message('error', 'Inventory image could not be removed: {path}', ['path' => $imagePath]);

            return false;
        }

        return true;
    }

    public function stockIn(int $inventoryId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordStockMovements($user)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#stock-in';
        $batchItemsJson = $this->postedScalar('batch_items_json');
        if ($batchItemsJson !== null && $batchItemsJson !== '') {
            return $this->stockInMany($inventoryId, $user, $access, $dashboardUrl, $batchItemsJson);
        }

        $productMode = $this->postedScalar('product_mode') ?? '';
        $isNewProduct = $productMode === 'new';
        $sourceSelection = $this->postedScalar('source_branch_id') ?? '';
        $isExternalSource = $sourceSelection === 'other';
        $destinationBranchId = $access->currentBranchId($user);
        $productId = (int) ($this->postedScalar('inventory_item_id') ?? '0');
        if (
            $destinationBranchId === null
            || ! $access->canAccessBranch($user, $destinationBranchId)
        ) {
            return redirect()->to($dashboardUrl)->with('error', 'Select a valid receiving branch.');
        }

        $rules = [
            'product_mode'     => 'required|in_list[existing,new]',
            'quantity'         => 'required|integer|greater_than[0]|less_than_equal_to[4294967295]',
            'cost_price'       => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
            'batch_number'     => 'required|max_length[100]',
            'expiry'            => $this->request->getPost('no_expiry') === '1' ? 'permit_empty' : 'required|valid_date[Y-m-d]',
            'no_expiry'         => 'permit_empty|in_list[1]',
            'date_received'    => 'required|valid_date[Y-m-d]',
            'submission_token' => 'required|regex_match[/\A[a-f0-9]{64}\z/]',
        ];
        $rules += [
            'source_branch_id'  => $isExternalSource
                ? 'required|in_list[other]'
                : 'required|is_natural_no_zero',
            'other_source_name' => $isExternalSource ? 'required|max_length[120]' : 'permit_empty|max_length[120]',
        ];
        if ($isNewProduct) {
            $rules += [
                'generics_name'   => 'permit_empty|max_length[120]',
                'brand_name'      => 'permit_empty|max_length[120]',
                'manufactured_by' => 'permit_empty|max_length[120]',
                'category'        => 'required|in_list[Branded,Generics,Galenicals,Grocery]',
                'strength_dosage' => 'required|max_length[120]',
                'srp'             => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
            ];
        } else {
            $rules += [
                'inventory_item_id' => 'required|is_natural_no_zero',
            ];
        }
        if (! $this->validate($rules)) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('stockInErrors', $this->validator->getErrors())
                ->with('reopen_stock_in_dialog', true);
        }

        $newProduct = null;
        $product = [];
        if ($isNewProduct) {
            if ($inventoryId !== 0 || $productId !== 0) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'The new product submission is invalid.')
                    ->with('reopen_stock_in_dialog', true);
            }
            $newProduct = [
                'generics_name'   => $this->optionalInventoryName($this->request->getPost('generics_name')) ?? '',
                'brand_name'      => trim((string) $this->request->getPost('brand_name')) ?: null,
                'manufactured_by' => trim((string) $this->request->getPost('manufactured_by')) ?: null,
                'category'        => (string) $this->request->getPost('category'),
                'strength_dosage' => trim((string) $this->request->getPost('strength_dosage')),
                'srp'             => (string) $this->request->getPost('srp'),
            ];
        } else {
            if ($inventoryId < 1 || $productId !== $inventoryId) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'Select a valid inventory product.')
                    ->with('reopen_stock_in_dialog', true);
            }
            $product = (new InventoryItemModel())->find($inventoryId);
            if (
                $product === null
                || ($product['archived_at'] ?? null) !== null
                || (int) $product['branch_id'] !== $destinationBranchId
            ) {
                return redirect()->to($dashboardUrl)
                    ->with('error', 'The selected product is not available in the receiving branch.')
                    ->with('reopen_stock_in_dialog', true);
            }
        }

        $sourceBranchId = $isExternalSource ? null : (int) $sourceSelection;
        if (
            $sourceBranchId !== null
            && $sourceBranchId === $destinationBranchId
        ) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Choose a source branch different from the receiving branch.')
                ->with('reopen_stock_in_dialog', true);
        }

        $sourceName = $this->postedScalar('other_source_name') ?? '';
        if ($sourceBranchId !== null) {
            $sourceBranch = (new BranchModel())->find($sourceBranchId);
            if ($sourceBranch === null) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'The selected source branch is no longer available.')
                    ->with('reopen_stock_in_dialog', true);
            }
            $sourceName = (string) $sourceBranch['name'];
        }

        $receipt = [
            'branch_id'        => $destinationBranchId,
            'source_branch_id' => $sourceBranchId,
            'quantity'         => (int) $this->request->getPost('quantity'),
            'cost_price'       => (string) $this->request->getPost('cost_price'),
            'batch_number'     => trim((string) $this->request->getPost('batch_number')),
            'expiry'           => $this->request->getPost('no_expiry') === '1' ? null : (string) $this->request->getPost('expiry'),
            'supplier_source'  => trim((string) $sourceName),
            'date_received'    => (string) $this->request->getPost('date_received'),
            'submission_token' => (string) $this->request->getPost('submission_token'),
        ];

        try {
            $receivedItem = (new InventoryReceivingService())->receive($product, $receipt, (int) $user['id'], $newProduct);
        } catch (DuplicateStockInSubmissionException $exception) {
            return redirect()->to($dashboardUrl)->with('error', 'This Stock Received transaction was already submitted.');
        } catch (DatabaseException $exception) {
            if (db_connect()->table('inventory_transactions')->where('submission_token', $receipt['submission_token'])->countAllResults() > 0) {
                return redirect()->to($dashboardUrl)->with('error', 'This Stock Received transaction was already submitted.');
            }
            log_message('error', 'Stock Received transaction failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'The Stock Received transaction could not be saved. No inventory quantity was changed.')
                ->with('reopen_stock_in_dialog', true);
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', $exception->getMessage())
                ->with('reopen_stock_in_dialog', true);
        }

        $branchId = (int) $receivedItem['branch_id'];
        session()->set('branch_id', $branchId);

        return redirect()->to($dashboardUrl)->with('success', 'Stock received and inventory was updated.');
    }

    private function stockInMany(
        int $inventoryId,
        array $user,
        AccessControl $access,
        string $dashboardUrl,
        string $batchItemsJson
    ) {
        if ($inventoryId !== 0 || strlen($batchItemsJson) > 1048576) {
            return redirect()->to($dashboardUrl)->with('error', 'The Stock Received list is invalid.');
        }

        try {
            $items = json_decode($batchItemsJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The Stock Received list could not be read.');
        }
        if (! is_array($items) || $items === []) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Add at least one product before recording stock received.');
        }

        $destinationBranchId = $access->currentBranchId($user);
        if ($destinationBranchId === null || ! $access->canAccessBranch($user, $destinationBranchId)) {
            return redirect()->to($dashboardUrl)->with('error', 'Select a valid receiving branch.');
        }

        $sourceSelection = $this->postedScalar('source_branch_id') ?? '';
        $sourceBranchId = null;
        $sourceName = $this->postedScalar('other_source_name') ?? '';
        if ($sourceSelection === 'other') {
            if ($sourceName === '' || strlen($sourceName) > 120) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a valid supplier or outside source name.');
            }
        } elseif (ctype_digit($sourceSelection) && (int) $sourceSelection > 0) {
            $sourceBranchId = (int) $sourceSelection;
            if ($sourceBranchId === $destinationBranchId) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'Choose a source branch different from the receiving branch.');
            }
            $sourceBranch = (new BranchModel())->find($sourceBranchId);
            if ($sourceBranch === null) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'The selected source branch is no longer available.');
            }
            $sourceName = (string) $sourceBranch['name'];
        } else {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Choose where the stock came from.');
        }

        $submissionToken = $this->postedScalar('submission_token') ?? '';
        if (! preg_match('/\A[a-f0-9]{64}\z/', $submissionToken)) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The Stock Received submission could not be verified.');
        }

        $inventory = new InventoryItemModel();
        $receipts = [];
        foreach ($items as $index => $item) {
            if (! is_array($item)) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'The Stock Received list contains an invalid product.');
            }

            $mode = $item['product_mode'] ?? null;
            $quantityValue = $item['quantity'] ?? null;
            $costPrice = $item['cost_price'] ?? null;
            $batchNumber = $item['batch_number'] ?? null;
            $expiry = $item['expiry'] ?? null;
            $dateReceived = $item['date_received'] ?? null;
            if (
                ! is_string($mode)
                || ! in_array($mode, ['existing', 'new'], true)
                || ! is_string($quantityValue)
                || ! is_string($costPrice)
                || ! is_string($batchNumber)
                || ! is_string($expiry)
                || ! is_bool($item['no_expiry'] ?? null)
                || ! is_string($dateReceived)
            ) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'A product in the Stock Received list is incomplete.');
            }

            $quantityString = (string) $quantityValue;
            $costPrice = trim((string) $costPrice);
            $batchNumber = trim($batchNumber);
            if (
                ! preg_match('/\A[1-9]\d{0,9}\z/', $quantityString)
                || (int) $quantityString > 4294967295
                || ! preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $costPrice)
                || $batchNumber === ''
                || strlen($batchNumber) > 100
                || (! $item['no_expiry'] && ! $this->isValidStockInDate($expiry))
                || ! $this->isValidStockInDate($dateReceived)
            ) {
                return redirect()->to($dashboardUrl)->withInput()->with('error', 'Check the quantity, cost, batch number, and dates for every product.');
            }

            $newProduct = null;
            $product = [];
            if ($mode === 'existing') {
                $productId = $item['inventory_item_id'] ?? null;
                if (! is_string($productId) || ! ctype_digit($productId) || (int) $productId < 1) {
                    return redirect()->to($dashboardUrl)->withInput()->with('error', 'Choose a valid existing product for every receipt.');
                }
                $product = $inventory->find((int) $productId);
                if (
                    $product === null
                    || ($product['archived_at'] ?? null) !== null
                    || (int) $product['branch_id'] !== $destinationBranchId
                ) {
                    return redirect()->to($dashboardUrl)->withInput()->with('error', 'A selected product is no longer available in the receiving branch.');
                }
            } else {
                $newProductValue = $item['new_product'] ?? null;
                if (! is_array($newProductValue)) {
                    return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter the product details for every new product.');
                }
                foreach (['generics_name', 'brand_name', 'manufactured_by', 'category', 'strength_dosage', 'srp'] as $field) {
                    if (isset($newProductValue[$field]) && ! is_string($newProductValue[$field])) {
                        return redirect()->to($dashboardUrl)->withInput()->with('error', 'The new product details are invalid.');
                    }
                }
                $newProduct = [
                    'generics_name'   => $this->optionalInventoryName($newProductValue['generics_name'] ?? null) ?? '',
                    'brand_name'      => trim((string) ($newProductValue['brand_name'] ?? '')),
                    'manufactured_by' => trim((string) ($newProductValue['manufactured_by'] ?? '')),
                    'category'        => (string) ($newProductValue['category'] ?? ''),
                    'strength_dosage' => trim((string) ($newProductValue['strength_dosage'] ?? '')),
                    'srp'             => trim((string) ($newProductValue['srp'] ?? '')),
                ];
                if (
                    strlen($newProduct['generics_name']) > 120
                    || strlen($newProduct['brand_name']) > 120
                    || strlen($newProduct['manufactured_by']) > 120
                    || strlen($newProduct['strength_dosage']) > 120
                    || $newProduct['strength_dosage'] === ''
                    || ! in_array($newProduct['category'], ['Branded', 'Generics', 'Galenicals', 'Grocery'], true)
                    || ! preg_match('/\A\d{1,8}(?:\.\d{1,2})?\z/', $newProduct['srp'])
                ) {
                    return redirect()->to($dashboardUrl)->withInput()->with('error', 'Check the required details for every new product.');
                }
            }

            $receipts[] = [
                'product' => $product,
                'new_product' => $newProduct,
                'receipt' => [
                    'branch_id'        => $destinationBranchId,
                    'source_branch_id' => $sourceBranchId,
                    'quantity'         => (int) $quantityString,
                    'cost_price'       => $costPrice,
                    'batch_number'     => $batchNumber,
                    'expiry'           => $item['no_expiry'] ? null : $expiry,
                    'supplier_source'  => $sourceName,
                    'date_received'    => $dateReceived,
                    'submission_token' => hash('sha256', $submissionToken . ':' . $index),
                ],
            ];
        }

        $submissionTokens = array_column(array_column($receipts, 'receipt'), 'submission_token');
        try {
            (new InventoryReceivingService())->receiveMany($receipts, (int) $user['id']);
        } catch (DuplicateStockInSubmissionException $exception) {
            return redirect()->to($dashboardUrl)->with('error', 'This Stock Received list was already submitted.');
        } catch (DatabaseException $exception) {
            if (db_connect()->table('inventory_transactions')->whereIn('submission_token', $submissionTokens)->countAllResults() > 0) {
                return redirect()->to($dashboardUrl)->with('error', 'This Stock Received list was already submitted.');
            }
            log_message('error', 'Multiple Stock Received transactions failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->withInput()->with('error', 'The Stock Received list could not be saved. No inventory quantity was changed.');
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)->withInput()->with('error', $exception->getMessage());
        }

        session()->set('branch_id', $destinationBranchId);

        return redirect()->to($dashboardUrl)
            ->with('success', count($receipts) . ' Stock Received products were recorded and inventory was updated.');
    }

    private function isValidStockInDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $errors = \DateTimeImmutable::getLastErrors();

        return $parsed !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $parsed->format('Y-m-d') === $date;
    }

    public function stockOut(int $inventoryId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordStockMovements($user)) {
            return redirect()->to('/');
        }

        return redirect()->to($access->dashboardPath((string) $user['role']) . '#stock-out')
            ->with('error', 'Stock Out is no longer available. Use Record Transfer to move stock.');
    }

    public function requestTransfer()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#stock-out';
        $batchItemsJson = $this->postedScalar('batch_items_json');
        if ($batchItemsJson !== null && $batchItemsJson !== '') {
            return $this->requestTransferMany($user, $access, $dashboardUrl, $batchItemsJson);
        }

        $sourceBranchId = $access->currentBranchId($user);
        $destinationSelection = $this->postedScalar('destination_branch_id');
        $otherRecipientName = $this->postedScalar('other_branch_name');
        $isOtherRecipient = $destinationSelection === 'other';
        $inventoryItemId = $this->postedScalar('inventory_item_id');
        $quantity = $this->postedScalar('quantity');
        $submissionToken = $this->postedScalar('submission_token');
        if (
            $sourceBranchId === null
            || ! $access->canAccessBranch($user, $sourceBranchId)
            || $destinationSelection === null
            || $inventoryItemId === null
            || $quantity === null
            || $submissionToken === null
            || ($isOtherRecipient && $otherRecipientName === null)
            || ! $this->validate([
                'destination_branch_id' => $isOtherRecipient ? 'required|in_list[other]' : 'required|is_natural_no_zero',
                'other_branch_name' => $isOtherRecipient ? 'required|max_length[120]' : 'permit_empty|max_length[120]',
                'inventory_item_id' => 'required|is_natural_no_zero',
                'quantity' => 'required|integer|greater_than[0]|less_than_equal_to[4294967295]',
                'submission_token' => 'required|regex_match[/\A[a-f0-9]{64}\z/]',
            ])
        ) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Choose a destination branch, product batch, and positive quantity.')
                ->with('reopen_transfer_dialog', true);
        }

        $sourceBranchId = (int) $sourceBranchId;
        $destinationBranchId = $isOtherRecipient ? null : (int) $destinationSelection;
        if (
            ! $isOtherRecipient
            && ($sourceBranchId === $destinationBranchId || ! $access->canAccessBranch($user, $destinationBranchId))
        ) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Choose a destination branch different from your active branch.')
                ->with('reopen_transfer_dialog', true);
        }

        try {
            $transferId = (new BranchTransferService())->request([
                'source_branch_id' => $sourceBranchId,
                'destination_branch_id' => $destinationBranchId,
                'other_recipient_name' => $isOtherRecipient ? $otherRecipientName : null,
                'inventory_item_id' => (int) $inventoryItemId,
                'quantity' => (int) $quantity,
                'submission_token' => $submissionToken,
            ], (int) $user['id'], (string) $user['username']);
        } catch (DatabaseException $exception) {
            log_message('error', 'Branch transfer request failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'The transfer request could not be saved. Inventory was not changed.')
                ->with('reopen_transfer_dialog', true);
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', $exception->getMessage())
                ->with('reopen_transfer_dialog', true);
        }

        return redirect()->to($dashboardUrl)
            ->with('success', 'Record Transfer #' . $transferId . ' is awaiting approval from an Owner or Admin. Inventory has not changed.');
    }

    private function requestTransferMany(
        array $user,
        AccessControl $access,
        string $dashboardUrl,
        string $batchItemsJson
    ) {
        $sourceBranchId = $access->currentBranchId($user);
        $destinationSelection = $this->postedScalar('destination_branch_id');
        $otherRecipientName = $this->postedScalar('other_branch_name');
        $submissionToken = $this->postedScalar('submission_token');
        $isOtherRecipient = $destinationSelection === 'other';
        $items = strlen($batchItemsJson) <= 262144 ? json_decode($batchItemsJson, true) : null;

        if (
            $sourceBranchId === null
            || ! $access->canAccessBranch($user, $sourceBranchId)
            || $destinationSelection === null
            || $submissionToken === null
            || preg_match('/\A[a-f0-9]{64}\z/', $submissionToken) !== 1
            || ($isOtherRecipient && $otherRecipientName === null)
            || ! is_array($items)
            || $items === []
            || array_keys($items) !== range(0, count($items) - 1)
            || ! $this->validate([
                'destination_branch_id' => $isOtherRecipient ? 'required|in_list[other]' : 'required|is_natural_no_zero',
                'other_branch_name' => $isOtherRecipient ? 'required|max_length[120]' : 'permit_empty|max_length[120]',
            ])
        ) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Choose a destination and add at least one valid product batch.')
                ->with('reopen_transfer_dialog', true);
        }

        $sourceBranchId = (int) $sourceBranchId;
        $destinationBranchId = $isOtherRecipient ? null : (int) $destinationSelection;
        if (
            ! $isOtherRecipient
            && ($sourceBranchId === $destinationBranchId || ! $access->canAccessBranch($user, $destinationBranchId))
        ) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Choose a destination branch different from your active branch.')
                ->with('reopen_transfer_dialog', true);
        }

        $transfers = [];
        $submissionTokens = [];
        foreach ($items as $index => $item) {
            if (
                ! is_array($item)
                || ! isset($item['inventory_item_id'], $item['quantity'])
                || (! is_int($item['inventory_item_id']) && ! is_string($item['inventory_item_id']))
                || (! is_int($item['quantity']) && ! is_string($item['quantity']))
                || preg_match('/\A[1-9][0-9]*\z/', (string) $item['inventory_item_id']) !== 1
                || preg_match('/\A[1-9][0-9]*\z/', (string) $item['quantity']) !== 1
            ) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'The transfer list contains an invalid product or quantity.')
                    ->with('reopen_transfer_dialog', true);
            }

            $inventoryItemId = (int) $item['inventory_item_id'];
            $quantity = (int) $item['quantity'];
            if ($inventoryItemId < 1 || $quantity < 1 || $quantity > 4294967295) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'The transfer list contains an invalid product or quantity.')
                    ->with('reopen_transfer_dialog', true);
            }

            $itemToken = hash('sha256', $submissionToken . ':' . $index);
            $submissionTokens[] = $itemToken;
            $transfers[] = [
                'source_branch_id' => $sourceBranchId,
                'destination_branch_id' => $destinationBranchId,
                'other_recipient_name' => $isOtherRecipient ? $otherRecipientName : null,
                'inventory_item_id' => $inventoryItemId,
                'quantity' => $quantity,
                'submission_token' => $itemToken,
            ];
        }

        try {
            $transferIds = (new BranchTransferService())->requestMany(
                $transfers,
                (int) $user['id'],
                (string) $user['username']
            );
        } catch (DatabaseException $exception) {
            log_message('error', 'Branch transfer list failed: {message}', ['message' => $exception->getMessage()]);

            $alreadySubmitted = db_connect()->table('branch_transfers')
                ->whereIn('submission_token', $submissionTokens)
                ->countAllResults() > 0;

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', $alreadySubmitted
                    ? 'This transfer list was already submitted.'
                    : 'The transfer list could not be saved. Inventory was not changed.')
                ->with('reopen_transfer_dialog', true);
        } catch (\RuntimeException $exception) {
            $alreadySubmitted = db_connect()->table('branch_transfers')
                ->whereIn('submission_token', $submissionTokens)
                ->countAllResults() > 0;

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', $alreadySubmitted
                    ? 'This transfer list was already submitted.'
                    : $exception->getMessage())
                ->with('reopen_transfer_dialog', true);
        }

        return redirect()->to($dashboardUrl)->with(
            'success',
            'Record Transfer submitted for ' . count($transferIds)
                . ' product(s). Each request is awaiting approval from an Owner or Admin. Inventory has not changed.'
        );
    }

    public function approveTransfer(int $transferId)
    {
        return $this->decideTransfer($transferId, false);
    }

    public function markTransferReady(int $transferId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#stock-out';
        $transfer = db_connect()->table('branch_transfers')
            ->select('source_branch_id, destination_branch_id, recipient_type')
            ->where('id', $transferId)
            ->get()
            ->getRowArray();
        if (
            $transfer === null
            || ! $access->canAccessBranch($user, (int) $transfer['source_branch_id'])
            || (
                $transfer['recipient_type'] !== 'other'
                && ! $access->canAccessBranch($user, (int) $transfer['destination_branch_id'])
            )
        ) {
            return redirect()->to($dashboardUrl)->with('error', 'This transfer is not available in your assigned branches.');
        }

        try {
            (new BranchTransferService())->markReadyForDelivery($transferId, (string) $user['role'], (int) $user['id']);

            return redirect()->to($dashboardUrl)->with('success', 'Transfer marked ready for delivery.');
        } catch (DatabaseException $exception) {
            log_message('error', 'Branch transfer ready update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The transfer could not be marked ready for delivery.');
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)->with('error', $exception->getMessage());
        }
    }

    public function deliverTransfer(int $transferId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#stock-out';
        $transfer = db_connect()->table('branch_transfers')
            ->select('source_branch_id, destination_branch_id, recipient_type')
            ->where('id', $transferId)
            ->get()
            ->getRowArray();
        if (
            $transfer === null
            || ! $access->canAccessBranch($user, (int) $transfer['source_branch_id'])
            || (
                $transfer['recipient_type'] !== 'other'
                && ! $access->canAccessBranch($user, (int) $transfer['destination_branch_id'])
            )
        ) {
            return redirect()->to($dashboardUrl)->with('error', 'This transfer is not available in your assigned branches.');
        }

        try {
            (new BranchTransferService())->markDelivered($transferId, (string) $user['role'], (int) $user['id']);

            return redirect()->to($dashboardUrl)->with(
                'success',
                'Transfer marked as delivered. Source inventory was deducted; destination inventory was not changed.'
            );
        } catch (DatabaseException $exception) {
            log_message('error', 'Branch transfer delivery update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The delivery status could not be saved.');
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)->with('error', $exception->getMessage());
        }
    }

    public function inAppNotifications()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Notifications are not available for this account.']);
        }

        $branchId = $access->currentBranchId($user);
        if ($branchId === null) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'No branch is available for notifications.']);
        }

        $feed = (new BranchTransferService())->notificationsForUserInBranch((int) $user['id'], $branchId);
        $dashboardPath = ltrim($access->dashboardPath((string) $user['role']), '/');
        foreach ($feed['notifications'] as &$notification) {
            $notification['url'] = site_url($dashboardPath) . '#stock-out';
            $notification['is_read'] = $notification['read_at'] !== null;
        }
        unset($notification);

        return $this->response->setJSON([
            'notifications' => $feed['notifications'],
            'unread_count' => $feed['unread_count'],
        ]);
    }

    public function markInAppNotificationRead(int $notificationId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Notifications are not available for this account.']);
        }

        $branchId = $access->currentBranchId($user);
        if ($branchId === null) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'No branch is available for notifications.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        $db = db_connect();
        $notification = $db->table('user_notifications AS n')
            ->select('n.id, n.read_at')
            ->join('branch_transfers AS t', 't.id = n.target_id')
            ->where('n.id', $notificationId)
            ->where('n.user_id', (int) $user['id'])
            ->where('n.target_type', 'branch_transfer')
            ->where('t.source_branch_id', $branchId)
            ->get()
            ->getRowArray();
        if ($notification === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'error' => 'Notification not found.',
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($notification['read_at'] === null) {
            $updated = $db->table('user_notifications')
                ->where('id', $notificationId)
                ->where('user_id', (int) $user['id'])
                ->where('read_at', null)
                ->update(['read_at' => date('Y-m-d H:i:s')]);
            if ($updated === false) {
                log_message('error', 'Could not mark in-app notification {id} as read.', ['id' => $notificationId]);

                return $this->response->setStatusCode(500)->setJSON([
                    'error' => 'The notification could not be marked as read.',
                    'csrfHash' => csrf_hash(),
                ]);
            }
        }

        return $this->response->setJSON([
            'success' => true,
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function rejectTransfer(int $transferId)
    {
        return $this->decideTransfer($transferId, true);
    }

    private function decideTransfer(int $transferId, bool $reject)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! in_array($user['role'], ['owner', 'admin'], true)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#stock-out';
        $transfer = db_connect()->table('branch_transfers')
            ->select('source_branch_id, destination_branch_id, recipient_type')
            ->where('id', $transferId)
            ->get()
            ->getRowArray();
        if (
            $transfer === null
            || ! $access->canAccessBranch($user, (int) $transfer['source_branch_id'])
            || (
                $transfer['recipient_type'] !== 'other'
                && ! $access->canAccessBranch($user, (int) $transfer['destination_branch_id'])
            )
        ) {
            return redirect()->to($dashboardUrl)->with('error', 'This transfer is not available in your assigned branches.');
        }

        try {
            $service = new BranchTransferService();
            if ($reject) {
                $service->reject($transferId, (string) $user['role'], (int) $user['id']);

                return redirect()->to($dashboardUrl)->with('success', 'Transfer rejected. Inventory was not changed.');
            }

            $result = $service->approve($transferId, (string) $user['role'], (int) $user['id']);
            if ($result['completed']) {
                return redirect()->to($dashboardUrl)
                    ->with('success', 'Transfer approved. Inventory will be deducted from the source branch only when the transfer is marked delivered. Use the product and batch details for packing, then mark it Ready for delivery when packing is complete.');
            }

            return redirect()->to($dashboardUrl)
                ->with('success', 'The branch transfer approval was recorded.');
        } catch (DatabaseException $exception) {
            log_message('error', 'Branch transfer decision failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)->with('error', 'The transfer decision could not be saved. Inventory was not changed.');
        } catch (\RuntimeException $exception) {
            return redirect()->to($dashboardUrl)->with('error', $exception->getMessage());
        }
    }

    private function postedScalar(string $key): ?string
    {
        $value = $this->request->getPost($key);

        return is_scalar($value) ? trim((string) $value) : null;
    }

    public function salesHistory()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordSales($user)) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Transaction history is not available for this account.',
            ]);
        }

        $branchId = $access->currentBranchId($user);
        if ($branchId === null || ! $access->canAccessBranch($user, $branchId)) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Transaction history is not available for this branch.',
            ]);
        }

        $businessDate = $this->request->getGet('date');
        if (! is_string($businessDate) || $businessDate === '' || $businessDate > $this->businessDate()) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Choose a valid date up to today.',
            ]);
        }

        try {
            $transactions = (new SalesService())->transactionsForBusinessDate(
                $branchId,
                $businessDate,
                $user['role'] === 'staff' ? (int) $user['id'] : null
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Choose a valid date up to today.',
            ]);
        }

        return $this->response->setJSON([
            'date' => $businessDate,
            'transactions' => $transactions,
        ]);
    }

    public function recordSale()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordSales($user)) {
            return redirect()->to('/');
        }

        $branchId = $access->currentBranchId($user);
        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#sales';
        if ($branchId === null) {
            return redirect()->to($dashboardUrl)->with('error', 'No valid branch is assigned to this account.');
        }
        if (db_connect()->table('beginning_balances')
            ->where('branch_id', $branchId)
            ->where('business_date', $this->businessDate())
            ->countAllResults() === 0) {
            return redirect()->to($dashboardUrl)
                ->with('error', 'Save the beginning balance before recording sales.');
        }

        $submissionToken = $this->request->getPost('submission_token');
        $postedItems = $this->request->getPost('items');
        if (! is_string($submissionToken) || ! preg_match('/\A[a-f0-9]{64}\z/', $submissionToken)) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'The sale form expired or is invalid. Please try again.')
                ->with('reopen_record_sale_dialog', true);
        }
        if (! is_array($postedItems) || $postedItems === []) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Add at least one product to the sale.')
                ->with('reopen_record_sale_dialog', true);
        }

        $items = [];
        foreach ($postedItems as $postedItem) {
            if (! is_array($postedItem)) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'The selected sale items are invalid.')
                    ->with('reopen_record_sale_dialog', true);
            }
            $rawInventoryItemId = $postedItem['inventory_item_id'] ?? null;
            $rawQuantity = $postedItem['quantity'] ?? null;
            if (
                ! is_scalar($rawInventoryItemId)
                || ! is_scalar($rawQuantity)
                || ! preg_match('/\A[0-9]+\z/', (string) $rawInventoryItemId)
                || ! preg_match('/\A[0-9]+\z/', (string) $rawQuantity)
            ) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'Each product must have a valid ID and a positive whole-number quantity.')
                    ->with('reopen_record_sale_dialog', true);
            }
            $inventoryItemId = (int) $rawInventoryItemId;
            $quantity = (int) $rawQuantity;
            if ($inventoryItemId < 1 || $inventoryItemId > 4294967295 || $quantity < 1 || $quantity > 4294967295) {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('error', 'Each product must have a valid ID and a positive whole-number quantity.')
                    ->with('reopen_record_sale_dialog', true);
            }
            $items[] = [
                'inventory_item_id' => $inventoryItemId,
                'quantity' => $quantity,
            ];
        }

        try {
            $payment = [
                'method' => $this->request->getPost('payment_method'),
                'cash_rendered' => $this->request->getPost('cash_rendered'),
                'gcash_rendered' => $this->request->getPost('gcash_rendered'),
                'gcash_reference_number' => $this->request->getPost('gcash_reference_number'),
                'discount_type' => $this->request->getPost('discount_type'),
                'discount_name' => $this->request->getPost('discount_name'),
                'discount_id_number' => $this->request->getPost('discount_id_number'),
                'discounts' => $this->request->getPost('discounts'),
            ];
            $sale = (new SalesService())->record($branchId, (int) $user['id'], $items, $submissionToken, $payment);
        } catch (DuplicateSaleTransactionException $exception) {
            return redirect()->to($dashboardUrl)->with('error', $exception->getMessage());
        } catch (SaleException $exception) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', $exception->getMessage())
                ->with('reopen_record_sale_dialog', true);
        } catch (DatabaseException $exception) {
            log_message('error', 'Sale recording failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'The sale could not be recorded. Please try again.')
                ->with('reopen_record_sale_dialog', true);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Sale recording failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'The sale could not be recorded. Please try again.')
                ->with('reopen_record_sale_dialog', true);
        }

        return redirect()->to(site_url('owner/sales/receipt/' . $sale['id']));
    }

    public function saleReceipt(int $transactionId)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordSales($user)) {
            return redirect()->to('/');
        }

        $db = db_connect();
        $transaction = $db->table('sale_transactions AS st')
            ->select('st.*, b.name AS branch_name, b.address AS branch_address, u.first_name AS staff_first_name, u.username AS staff_username')
            ->join('branches AS b', 'b.id = st.branch_id')
            ->join('users AS u', 'u.id = st.actor_id', 'left')
            ->where('st.id', $transactionId)
            ->get()
            ->getRowArray();

        if (
            $transaction === null
            || ! $access->canAccessBranch($user, (int) $transaction['branch_id'])
            || ($user['role'] === 'staff' && (int) $transaction['actor_id'] !== (int) $user['id'])
        ) {
            return redirect()->to($access->dashboardPath((string) $user['role']) . '#sales')
                ->with('error', 'The sales receipt could not be found for an accessible branch.');
        }

        $items = $db->table('sales AS s')
            ->select('s.quantity, s.unit_price, s.total_amount AS subtotal, i.generics_name, i.brand_name, i.strength_dosage, i.batch_number')
            ->join('inventory_items AS i', 'i.id = s.inventory_item_id')
            ->where('s.transaction_id', $transactionId)
            ->orderBy('s.id', 'ASC')
            ->get()
            ->getResultArray();
        $discounts = $db->table('sale_transaction_discounts')
            ->where('transaction_id', $transactionId)
            ->orderBy('discount_order', 'ASC')
            ->get()
            ->getResultArray();

        if ($items === []) {
            log_message('error', 'Sales transaction {id} has no recorded items.', ['id' => $transactionId]);

            return redirect()->to($access->dashboardPath((string) $user['role']) . '#sales')
                ->with('error', 'The receipt has no recorded sale items. Contact the system administrator.');
        }

        return view('sale_receipt', [
            'transaction' => $transaction,
            'items' => $items,
            'discounts' => $discounts,
            'staffName' => trim((string) ($transaction['staff_first_name'] ?? ''))
                ?: ($transaction['staff_username'] ?? 'Deleted account'),
            'salesUrl' => site_url(ltrim($access->dashboardPath((string) $user['role']), '/') . '#sales'),
        ]);
    }

    public function saveBeginningBalance()
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordSales($user)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role']) . '#sales';
        $branchId = $access->currentBranchId($user);
        if ($branchId === null) {
            return redirect()->to($dashboardUrl)->with('error', 'No valid branch is assigned to this account.');
        }

        if (! $this->validate([
            'beginning_balance' => 'required|regex_match[/\A\d{1,10}(?:\.\d{1,2})?\z/]',
        ])) {
            return redirect()->to($dashboardUrl)
                ->withInput()
                ->with('error', 'Enter a beginning balance of 0 or greater, with up to 2 decimal places.')
                ->with('reopen_beginning_balance_dialog', true);
        }

        try {
            (new BeginningBalanceService())->record(
                $branchId,
                (int) $user['id'],
                $this->businessDate(),
                (string) $this->request->getPost('beginning_balance')
            );
        } catch (DuplicateBeginningBalanceException $exception) {
            return redirect()->to($dashboardUrl)->with('error', $exception->getMessage());
        } catch (DatabaseException $exception) {
            log_message('error', 'Beginning balance could not be saved: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->with('error', 'The beginning balance could not be saved. Please try again.')
                ->with('reopen_beginning_balance_dialog', true);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Beginning balance could not be saved: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->with('error', 'The beginning balance could not be saved. Please try again.')
                ->with('reopen_beginning_balance_dialog', true);
        }

        return redirect()->to($dashboardUrl)->with('success', 'The beginning balance was saved for today.');
    }

    public function activityLogs()
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        return $this->response->setJSON([
            'logs' => (new \App\Models\AuditLogModel())->select(
                "audit_logs.*, COALESCE(NULLIF(TRIM(users.first_name), ''), users.username, 'System') AS actor_display_name",
                false
            )
                ->join('users', 'users.id = audit_logs.actor_id', 'left')
                ->orderBy('audit_logs.created_at', 'DESC')
                ->findAll(100),
        ]);
    }

    public function openBranch()
    {
        $user = (new AccessControl())->currentUser();
        if ($user === null) {
            return redirect()->to('/');
        }

        $branchId = (int) $this->request->getPost('branch_id');
        $branch = (new BranchModel())->find($branchId);
        if ($branch === null || ! (new AccessControl())->canAccessBranch($user, $branchId)) {
            return redirect()->to('/owner#user-management')->with('error', 'Select a valid branch.');
        }

        session()->set('branch_id', (int) $branch['id']);
        (new AccessControl())->log('branch.opened', 'branch', $branchId);

        return redirect()->to((new AccessControl())->dashboardPath($user['role']))
            ->with('success', 'Now viewing ' . $branch['name'] . '.');
    }

    private function storeBranchLogo(UploadedFile $logo): string
    {
        $uploadPath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'branches';
        if (! is_dir($uploadPath) && ! mkdir($uploadPath, 0755, true) && ! is_dir($uploadPath)) {
            log_message('error', 'Branch logo directory could not be created: {path}', ['path' => $uploadPath]);

            throw new \RuntimeException('Branch logo storage is unavailable. Please try again.');
        }

        $filename = $logo->getRandomName();
        try {
            $logo->move($uploadPath, $filename);
        } catch (\RuntimeException $exception) {
            log_message('error', 'Branch logo could not be saved: {message}', ['message' => $exception->getMessage()]);

            throw new \RuntimeException('The branch logo could not be uploaded. Please try again.', 0, $exception);
        }

        return 'uploads/branches/' . $filename;
    }

    private function removeBranchLogo(string $logoPath): bool
    {
        $prefix = 'uploads/branches/';
        $filename = str_starts_with($logoPath, $prefix) ? substr($logoPath, strlen($prefix)) : '';
        if ($filename === '' || basename($filename) !== $filename) {
            log_message('warning', 'Skipping removal of a branch logo outside managed storage: {path}', ['path' => $logoPath]);

            return true;
        }

        if (db_connect()->table('branches')->where('logo_path', $logoPath)->countAllResults() > 0) {
            return true;
        }

        $filePath = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'branches' . DIRECTORY_SEPARATOR . $filename;
        if (is_file($filePath) && ! unlink($filePath)) {
            log_message('error', 'Branch logo could not be removed: {path}', ['path' => $filePath]);

            return false;
        }

        return true;
    }

    public function createUser()
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $rules = [
            'username'         => 'required|min_length[3]|max_length[50]|regex_match[/\\A[A-Za-z0-9._-]+\\z/]',
            'password'         => 'required|min_length[12]|max_length[72]',
            'role'             => 'required|in_list[' . implode(',', self::CREATABLE_ROLES) . ']',
        ];

        if (! $this->validate($rules)) {
            return redirect()->to('/owner#user-management')->with('errors', $this->validator->getErrors());
        }

        $role = (string) $this->request->getPost('role');
        if ($role === 'owner') {
            $branchIds = array_map(
                'intval',
                array_column((new BranchModel())->select('id')->orderBy('id', 'ASC')->findAll(), 'id')
            );
            if ($branchIds === []) {
                return redirect()->to('/owner#user-management')->with('error', 'Create a branch before creating an Owner account.');
            }
        } else {
            $postedBranchIds = (array) $this->request->getPost('branch_ids');
            $branchIds = array_values(array_unique(array_filter(array_map('intval', $postedBranchIds))));
            if ($branchIds === [] || count($branchIds) !== count($postedBranchIds)) {
                return redirect()->to('/owner#user-management')->with('error', 'Select one or more valid branches for this account.');
            }
            $validBranches = (new BranchModel())->whereIn('id', $branchIds)->findAll();
            if (count($validBranches) !== count($branchIds)) {
                return redirect()->to('/owner#user-management')->with('error', 'Select one or more valid branches for this account.');
            }
        }

        $users    = new UserModel();
        $username = strtolower(trim((string) $this->request->getPost('username')));
        if ($users->where('username', $username)->first() !== null) {
            return redirect()->to('/owner#user-management')->with('error', 'That username is already in use.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $created = $users->insert([
                'username'      => $username,
                'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
                'role'          => $role,
                'branch_id'     => $branchIds[0],
                'is_active'     => 1,
                'owner_marker'  => null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            if ($created === false) {
                $db->transRollback();

                return redirect()->to('/owner#user-management')->with('error', 'The account could not be created. Please check the details and try again.');
            }
            $userId = (int) $users->getInsertID();
            $db->table('user_branch_assignments')->insertBatch(array_map(
                static fn (int $branchId): array => [
                    'user_id'    => $userId,
                    'branch_id'  => $branchId,
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                $branchIds
            ));
            $db->table('audit_logs')->insert([
                'actor_id'   => (int) session()->get('user_id'),
                'event_type' => 'user.created',
                'target_type' => 'user',
                'target_id'  => $userId,
                'details'    => json_encode(['role' => $role, 'branch_ids' => $branchIds], JSON_THROW_ON_ERROR),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to('/owner#user-management')->with('error', 'The account could not be created. Please check the details and try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Owner-created account failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#user-management')->with('error', 'The account could not be created. Please check the details and try again.');
        }

        return redirect()->to('/owner#user-management')
            ->with('success', 'The account was created. Give the user their username and password securely.');
    }

    public function updateUserRoleBranch(int $userId)
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $users = new UserModel();
        $user = $users->find($userId);
        if ($user === null) {
            return redirect()->to('/owner#user-management')->with('error', 'The account could not be found.');
        }
        if ($user['role'] === 'owner') {
            return redirect()->to('/owner#user-management')->with('error', 'Owner accounts cannot be changed through role assignment.');
        }

        $rules = [
            'username'   => 'required|max_length[254]',
            'role'       => 'required|in_list[admin,staff]',
            'branch_ids' => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/owner#user-management')->withInput()->with('error', 'Choose a valid role and one or more branches.');
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $currentUsername = strtolower((string) $user['username']);
        if (
            $username === ''
            || ($username !== $currentUsername && preg_match('/\A[A-Za-z0-9._-]{3,50}\z/', $username) !== 1)
        ) {
            return redirect()->to('/owner#user-management')->with('error', 'Use 3 to 50 letters, numbers, periods, underscores, or hyphens for the username.');
        }
        if ($username !== $currentUsername && (new UserModel())->where('username', $username)->first() !== null) {
            return redirect()->to('/owner#user-management')->with('error', 'That username is already in use.');
        }

        $role = (string) $this->request->getPost('role');
        $branchIds = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('branch_ids')))));
        if ($branchIds === [] || count((new BranchModel())->whereIn('id', $branchIds)->findAll()) !== count($branchIds)) {
            return redirect()->to('/owner#user-management')->withInput()->with('error', 'Select one or more valid branches for this account.');
        }

        if ((int) $user['id'] === (int) session()->get('user_id') && $role !== $user['role']) {
            return redirect()->to('/owner#user-management')->with('error', 'You cannot change your own role.');
        }

        $db = db_connect();
        $db->transBegin();
        try {
            $updated = $users->update($userId, [
                'role'      => $role,
                'branch_id' => $branchIds[0],
                'username'  => $username,
            ]);
            if ($updated === false) {
                $db->transRollback();

                return redirect()->to('/owner#user-management')->with('error', 'The account role and branches could not be updated. Please try again.');
            }
            $db->table('user_branch_assignments')->where('user_id', $userId)->delete();
            $db->table('user_branch_assignments')->insertBatch(array_map(
                static fn (int $branchId): array => [
                    'user_id'    => $userId,
                    'branch_id'  => $branchId,
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                $branchIds
            ));
            $db->table('audit_logs')->insert([
                'actor_id'   => (int) session()->get('user_id'),
                'event_type' => 'user.permissions_changed',
                'target_type' => 'user',
                'target_id'  => $userId,
                'details'    => json_encode(['role' => $role, 'branch_ids' => $branchIds, 'username' => $username], JSON_THROW_ON_ERROR),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to('/owner#user-management')->with('error', 'The account role and branches could not be updated. Please try again.');
            }
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'User role and branch update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#user-management')->with('error', 'The account role and branch could not be updated. Please try again.');
        }

        return redirect()->to('/owner#user-management')->with('success', 'The account role and branch were updated.');
    }

    public function toggleStatus(int $userId)
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $users = new UserModel();
        $user  = $users->find($userId);

        if ($user === null) {
            return redirect()->to('/owner#user-management')->with('error', 'The account could not be found.');
        }

        if ((int) $user['id'] === (int) session()->get('user_id')) {
            return redirect()->to('/owner#user-management')->with('error', 'You cannot disable your own account.');
        }

        $isActive = (int) $user['is_active'] === 1;
        if ($isActive && $user['role'] === 'owner') {
            $activeOwners = $users
                ->where('role', 'owner')
                ->where('is_active', 1)
                ->countAllResults();

            if ($activeOwners <= 1) {
                return redirect()->to('/owner#user-management')->with('error', 'The last active owner account cannot be disabled.');
            }
        }

        try {
            $updated = $users->update($userId, ['is_active' => $isActive ? 0 : 1]);
        } catch (DatabaseException $exception) {
            log_message('error', 'Account status update failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner#user-management')->with('error', 'The account status could not be changed. Please try again.');
        }

        if ($updated === false) {
            return redirect()->to('/owner#user-management')->with('error', 'The account status could not be changed. Please try again.');
        }
        (new AccessControl())->log($isActive ? 'user.deactivated' : 'user.activated', 'user', $userId);

        return redirect()->to('/owner#user-management')->with(
            'success',
            $isActive ? 'The account was disabled.' : 'The account was enabled.'
        );
    }

    public function createBranch()
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $rules = [
            'branch_name'    => 'required|max_length[120]',
            'branch_address' => 'permit_empty|max_length[255]',
        ];
        $logo = $this->request->getFile('branch_logo');
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['branch_logo'] = 'uploaded[branch_logo]|is_image[branch_logo]|mime_in[branch_logo,image/jpeg,image/png,image/webp]|ext_in[branch_logo,jpg,jpeg,png,webp]|max_size[branch_logo,2048]';
        }
        if (! $this->validate($rules)) {
            return $this->redirectToBranchCreate('Enter a valid branch name, address up to 255 characters, and optional JPG, PNG, or WebP logo up to 2 MB.');
        }

        $name = trim((string) $this->request->getPost('branch_name'));
        $address = trim((string) $this->request->getPost('branch_address'));
        if ($name === '') {
            return $this->redirectToBranchCreate('Enter a branch name up to 120 characters long.');
        }

        $branches = new BranchModel();
        if ($branches->where('name', $name)->first() !== null) {
            return $this->redirectToBranchCreate('A branch with that name already exists.');
        }

        $logoPath = null;
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $logoPath = $this->storeBranchLogo($logo);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Branch logo upload failed: {message}', ['message' => $exception->getMessage()]);

                return $this->redirectToBranchCreate($exception->getMessage());
            }
        }

        try {
            $created = $branches->insert([
                'name'       => $name,
                'logo_path'  => $logoPath,
                'address'    => $address === '' ? null : $address,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            if ($logoPath !== null) {
                $this->removeBranchLogo($logoPath);
            }
            log_message('error', 'Branch creation failed: {message}', ['message' => $exception->getMessage()]);

            return $this->redirectToBranchCreate('The branch could not be created. Please try again.');
        }

        if ($created === false) {
            if ($logoPath !== null) {
                $this->removeBranchLogo($logoPath);
            }

            return $this->redirectToBranchCreate('The branch could not be created. Please try again.');
        }
        (new AccessControl())->log('branch.created', 'branch', (int) $branches->getInsertID(), ['name' => $name, 'has_logo' => $logoPath !== null]);

        return redirect()->to('/owner#user-management')
            ->with('success', 'The branch was added.')
            ->with('reopen_branches_dialog', true);
    }

    private function redirectToBranchEdit(int $branchId, string $message)
    {
        return redirect()->to('/owner#user-management')
            ->withInput()
            ->with('error', $message)
            ->with('reopen_branches_dialog', true)
            ->with('reopen_branch_edit_id', $branchId);
    }

    private function redirectToBranchCreate(string $message)
    {
        return redirect()->to('/owner#user-management')
            ->withInput()
            ->with('error', $message)
            ->with('reopen_branches_dialog', true)
            ->with('reopen_branch_create', true);
    }

    public function renameBranch(int $branchId)
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $branches = new BranchModel();
        $branch = $branches->find($branchId);
        if ($branch === null) {
            return redirect()->to('/owner')->with('error', 'The branch could not be found.');
        }

        $rules = [
            'branch_name'    => 'required|max_length[120]',
            'branch_address' => 'permit_empty|max_length[255]',
        ];
        $logo = $this->request->getFile('branch_logo');
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['branch_logo'] = 'uploaded[branch_logo]|is_image[branch_logo]|mime_in[branch_logo,image/jpeg,image/png,image/webp]|ext_in[branch_logo,jpg,jpeg,png,webp]|max_size[branch_logo,2048]';
        }
        if (! $this->validate($rules)) {
            return $this->redirectToBranchEdit($branchId, 'Enter a valid branch name, address up to 255 characters, and optional JPG, PNG, or WebP logo up to 2 MB.');
        }

        $name = trim((string) $this->request->getPost('branch_name'));
        $address = trim((string) $this->request->getPost('branch_address'));
        if ($name === '') {
            return $this->redirectToBranchEdit($branchId, 'Enter a branch name up to 120 characters long.');
        }

        $duplicate = $branches->where('name', $name)->where('id !=', $branchId)->first();
        if ($duplicate !== null) {
            return $this->redirectToBranchEdit($branchId, 'A branch with that name already exists.');
        }

        $logoPath = null;
        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $logoPath = $this->storeBranchLogo($logo);
            } catch (\RuntimeException $exception) {
                log_message('error', 'Branch logo upload failed: {message}', ['message' => $exception->getMessage()]);

                return $this->redirectToBranchEdit($branchId, $exception->getMessage());
            }
        }

        $changes = [
            'name'    => $name,
            'address' => $address === '' ? null : $address,
        ];
        if ($logoPath !== null) {
            $changes['logo_path'] = $logoPath;
        }

        try {
            $updated = $branches->update($branchId, $changes);
        } catch (DatabaseException $exception) {
            if ($logoPath !== null) {
                $this->removeBranchLogo($logoPath);
            }
            log_message('error', 'Branch rename failed: {message}', ['message' => $exception->getMessage()]);

            return $this->redirectToBranchEdit($branchId, 'The branch could not be renamed. Please try again.');
        }

        if ($updated === false) {
            if ($logoPath !== null) {
                $this->removeBranchLogo($logoPath);
            }

            return $this->redirectToBranchEdit($branchId, 'The branch could not be renamed. Please try again.');
        }
        if ($logoPath !== null && ! empty($branch['logo_path']) && ! $this->removeBranchLogo((string) $branch['logo_path'])) {
            return redirect()->to('/owner#user-management')
                ->with('success', 'The branch was updated.')
                ->with('error', 'The new branch logo was saved, but the previous logo file could not be removed.');
        }
        (new AccessControl())->log('branch.renamed', 'branch', $branchId, ['name' => $name, 'has_logo' => $logoPath !== null || ! empty($branch['logo_path'])]);

        return redirect()->to('/owner#user-management')
            ->with('success', 'The branch was renamed.')
            ->with('reopen_branches_dialog', true);
    }

    public function deleteBranch(int $branchId)
    {
        if (! $this->isOwner()) {
            return redirect()->to('/');
        }

        $branches = new BranchModel();
        $branch = $branches->find($branchId);
        if ($branch === null) {
            return redirect()->to('/owner')->with('error', 'The branch could not be found.');
        }

        $defaultBranch = $branches->orderBy('id', 'ASC')->first();
        if ($defaultBranch !== null && (int) $defaultBranch['id'] === $branchId) {
            return redirect()->to('/owner')->with('error', 'The default branch cannot be deleted.');
        }

        $db = db_connect();
        $branchBalances = $db->table('beginning_balances')
            ->select('business_date')
            ->where('branch_id', $branchId)
            ->get()
            ->getResultArray();
        foreach ($branchBalances as $branchBalance) {
            if ($db->table('beginning_balances')
                ->where('branch_id', $defaultBranch['id'])
                ->where('business_date', $branchBalance['business_date'])
                ->countAllResults() > 0) {
                return redirect()->to('/owner')->with(
                    'error',
                    'The branch cannot be deleted because its beginning balance for '
                        . $branchBalance['business_date']
                        . ' conflicts with the default branch balance.'
                );
            }
        }

        $db->transBegin();
        try {
            $db->table('users')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->table('inventory_items')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->table('inventory_transactions')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->table('sale_transactions')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->table('sales')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->table('beginning_balances')->where('branch_id', $branchId)->update(['branch_id' => $defaultBranch['id']]);
            $db->query(
                'INSERT IGNORE INTO `product_branch_assignments` (`product_id`, `branch_id`) SELECT `product_id`, ? FROM `product_branch_assignments` WHERE `branch_id` = ?',
                [$defaultBranch['id'], $branchId]
            );
            $usersWithBranch = $db->table('user_branch_assignments')->select('user_id')->where('branch_id', $branchId)->get()->getResultArray();
            $db->table('user_branch_assignments')->where('branch_id', $branchId)->delete();
            foreach ($usersWithBranch as $assignment) {
                $hasDefault = $db->table('user_branch_assignments')
                    ->where('user_id', $assignment['user_id'])
                    ->where('branch_id', $defaultBranch['id'])
                    ->countAllResults();
                if ($hasDefault === 0) {
                    $db->table('user_branch_assignments')->insert([
                        'user_id'    => $assignment['user_id'],
                        'branch_id'  => $defaultBranch['id'],
                        'created_at' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
            $deleted = $branches->delete($branchId);
            if ($deleted === false || $db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to('/owner')->with('error', 'The branch could not be deleted. Please try again.');
            }
            (new AccessControl())->log('branch.deleted', 'branch', $branchId, ['name' => $branch['name']]);
            $db->transCommit();
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Branch deletion failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/owner')->with('error', 'The branch could not be deleted. Please try again.');
        }

        if ((int) session()->get('branch_id') === $branchId) {
            session()->set('branch_id', $defaultBranch['id']);
        }

        return redirect()->to('/owner#user-management')
            ->with('success', 'The branch was deleted. Its inventory, transaction history, and beginning balances were moved to the default branch.')
            ->with('reopen_branches_dialog', true);
    }

    private function isOwner(): bool
    {
        return session()->get('user_id') !== null
            && session()->get('user_role') === 'owner'
            && (new UserModel())
                ->where('id', session()->get('user_id'))
                ->where('role', 'owner')
                ->where('is_active', 1)
                ->first() !== null;
    }

    private function canManageInventory(): bool
    {
        $user = (new AccessControl())->currentUser();

        return $user !== null && (new AccessControl())->canManageInventory($user);
    }

    private function canAddInventory(): bool
    {
        $access = new AccessControl();
        $user = $access->currentUser();

        return $user !== null && $access->canAddInventory($user);
    }

    private function inventoryBranchId(bool $forAdd = false): ?int
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! ($forAdd
            ? $access->canAddInventory($user)
            : $access->canManageInventory($user))) {
            return null;
        }

        return $access->currentBranchId($user);
    }

    private function optionalInventoryName(?string $value): ?string
    {
        $name = trim((string) $value);

        return $name === '' || strcasecmp($name, 'none') === 0 ? null : $name;
    }

    private function recordStockMovement(int $inventoryId, string $movementType)
    {
        $access = new AccessControl();
        $user = $access->currentUser();
        if ($user === null || ! $access->canRecordStockMovements($user)) {
            return redirect()->to('/');
        }

        $dashboardUrl = $access->dashboardPath((string) $user['role'])
            . ($movementType === 'in' ? '#stock-in' : '#stock-out');
        $branchId = $access->currentBranchId($user);
        if ($movementType === 'in') {
            $requestedBranchId = (int) $this->request->getPost('branch_id');
            if (! $access->canAccessBranch($user, $requestedBranchId)) {
                return redirect()->to($dashboardUrl)->with('error', 'Select a branch assigned to your account.');
            }
            $branchId = $requestedBranchId;
        }
        $inventory = (new InventoryItemModel())->find($inventoryId);
        if ($branchId === null || $inventory === null || (int) $inventory['branch_id'] !== $branchId) {
            return redirect()->to($dashboardUrl)
                ->with('error', 'The inventory item is not available in the selected branch.')
                ->with('reopen_stock_in_dialog', $movementType === 'in');
        }
        $rules = [
            'quantity' => 'required|integer|greater_than[0]|less_than_equal_to[4294967295]',
        ];
        if ($movementType === 'in') {
            $rules += [
                'branch_id'       => 'required|is_natural_no_zero',
                'inventory_item_id' => 'required|is_natural_no_zero',
                'cost_price'      => 'required|decimal|regex_match[/\A\d{1,8}(?:\.\d{1,2})?\z/]|greater_than_equal_to[0]',
                'supplier_source' => 'required|max_length[120]',
                'date_received'   => 'required|valid_date[Y-m-d]',
                'reference_number' => 'required|max_length[100]',
            ];
        } else {
            $rules['notes'] = 'permit_empty|max_length[255]';
        }

        if (! $this->validate($rules)) {
            if ($movementType === 'in') {
                return redirect()->to($dashboardUrl)
                    ->withInput()
                    ->with('stockInErrors', $this->validator->getErrors())
                    ->with('reopen_stock_in_dialog', true);
            }

            return redirect()->to($dashboardUrl)->withInput()->with('error', 'Enter a positive quantity and a note of 255 characters or fewer.');
        }
        if ($movementType === 'in' && (int) $this->request->getPost('inventory_item_id') !== $inventoryId) {
            return redirect()->to($dashboardUrl)->with('error', 'Select a valid product for the stock-in record.');
        }

        $quantity = (int) $this->request->getPost('quantity');
        $db = db_connect();
        $db->transBegin();
        try {
            if ($movementType === 'in') {
                $db->query(
                    'UPDATE `inventory_items` SET `quantity` = `quantity` + ? WHERE `id` = ? AND `branch_id` = ? AND `quantity` <= ?',
                    [$quantity, $inventoryId, $branchId, 4294967295 - $quantity]
                );
            } else {
                $db->query(
                    'UPDATE `inventory_items` SET `quantity` = `quantity` - ? WHERE `id` = ? AND `branch_id` = ? AND `quantity` >= ?',
                    [$quantity, $inventoryId, $branchId, $quantity]
                );
            }
            if ($db->affectedRows() !== 1) {
                $db->transRollback();

                return redirect()->to($dashboardUrl)
                    ->with('error', $movementType === 'out'
                        ? 'There is not enough stock for that transfer quantity.'
                        : 'The stock quantity would exceed the allowed maximum.')
                    ->with('reopen_stock_in_dialog', $movementType === 'in');
            }

            $db->table('inventory_transactions')->insert([
                'inventory_item_id' => $inventoryId,
                'branch_id'         => $branchId,
                'actor_id'          => (int) session()->get('user_id'),
                'movement_type'     => $movementType,
                'quantity'          => $quantity,
                'notes'             => $movementType === 'out' ? (trim((string) $this->request->getPost('notes')) ?: null) : null,
                'cost_price'        => $movementType === 'in' ? (string) $this->request->getPost('cost_price') : null,
                'supplier_source'   => $movementType === 'in' ? trim((string) $this->request->getPost('supplier_source')) : null,
                'received_at'       => $movementType === 'in' ? (string) $this->request->getPost('date_received') : null,
                'reference_number'  => $movementType === 'in' ? trim((string) $this->request->getPost('reference_number')) : null,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
            $db->table('audit_logs')->insert([
                'actor_id'   => (int) session()->get('user_id'),
                'event_type' => 'inventory.stock_' . $movementType,
                'target_type' => 'inventory_item',
                'target_id'  => $inventoryId,
                'details'    => json_encode([
                    'branch_id' => $branchId,
                    'quantity' => $quantity,
                    'cost_price' => $movementType === 'in' ? (string) $this->request->getPost('cost_price') : null,
                    'supplier_source' => $movementType === 'in' ? trim((string) $this->request->getPost('supplier_source')) : null,
                    'date_received' => $movementType === 'in' ? (string) $this->request->getPost('date_received') : null,
                    'reference_number' => $movementType === 'in' ? trim((string) $this->request->getPost('reference_number')) : null,
                ], JSON_THROW_ON_ERROR),
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            if ($db->transStatus() === false) {
                $db->transRollback();

                return redirect()->to($dashboardUrl)
                    ->with('error', 'The stock movement could not be saved.')
                    ->with('reopen_stock_in_dialog', $movementType === 'in');
            }
            $db->transCommit();
            if ($movementType === 'in') {
                session()->set('branch_id', $branchId);
            }
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Stock movement could not be recorded: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to($dashboardUrl)
                ->with('error', 'The stock movement could not be saved.')
                ->with('reopen_stock_in_dialog', $movementType === 'in');
        }

        return redirect()->to($dashboardUrl)
            ->with('success', 'The stock movement was recorded.');
    }

    private function branchReportSummary(int $branchId): array
    {
        $db = db_connect();
        $lowStockThreshold = max(0, (int) env('INVENTORY_LOW_STOCK_THRESHOLD', 100));
        $inventory = $db->table('inventory_items')->select('COUNT(*) AS item_count, COALESCE(SUM(quantity), 0) AS total_quantity')
            ->where('branch_id', $branchId)->where('archived_at', null)->get()->getRowArray();
        $salesReportService = new OwnerSalesManagementService();
        $salesByCategory = $salesReportService->salesByCategory($branchId);
        $inventoryByCategory = $salesReportService->inventoryValueByCategory($branchId);

        return [
            'item_count' => (int) ($inventory['item_count'] ?? 0),
            'total_quantity' => (int) ($inventory['total_quantity'] ?? 0),
            'low_stock_threshold' => $lowStockThreshold,
            'low_stock' => $db->table('inventory_items')->where('branch_id', $branchId)->where('archived_at', null)->where('quantity <=', $lowStockThreshold)->countAllResults(),
            'transactions' => $db->table('inventory_transactions')->where('branch_id', $branchId)
                ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-30 days')))->countAllResults(),
            'sales_by_category' => $salesByCategory['categories'],
            'sales_total' => $salesByCategory['total'],
            'inventory_by_category' => $inventoryByCategory['categories'],
        ];
    }

    private function businessDate(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Manila')))->format('Y-m-d');
    }

    private function canAccessProduct(int $productId): bool
    {
        if (! $this->canManageInventory()) {
            return false;
        }
        if ($this->isOwner()) {
            return (new ProductModel())->where('archived_at', null)->find($productId) !== null;
        }

        $branchId = $this->inventoryBranchId();
        if ($branchId === null) {
            return false;
        }

        return db_connect()->table('product_branch_assignments')
            ->where('product_id', $productId)
            ->where('branch_id', $branchId)
            ->countAllResults() > 0;
    }

    private function productsForBranch(int $branchId, bool $isOwner): array
    {
        $products = (new ProductModel())->where('archived_at', null);
        if (! $isOwner) {
            $products->select('products.*')
                ->join('product_branch_assignments AS pba', 'pba.product_id = products.id')
                ->where('pba.branch_id', $branchId);
        }

        return $products->orderBy('product_name', 'ASC')->findAll();
    }
}
