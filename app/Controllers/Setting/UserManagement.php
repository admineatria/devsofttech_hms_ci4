<?php

namespace App\Controllers\Setting;

use App\Controllers\BaseController;
use App\Libraries\BridgeNotifyService;
use App\Libraries\PermissionCatalog;
use App\Libraries\UserSessionRegistry;
use App\Models\UserProfileModel;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Models\UserModel;

class UserManagement extends BaseController
{
    private function profileModel(): UserProfileModel
    {
        return model(UserProfileModel::class);
    }
    private function currentUserId(): int
    {
        return function_exists('auth') ? (int) (auth()->user()->id ?? 0) : 0;
    }

    private function canManageAdmins(): bool
    {
        return function_exists('auth') && auth()->loggedIn() && auth()->user()->can('users.manage-admins');
    }

    private function availableRoles(): array
    {
        $roles = (array) setting('AuthGroups.groups');
        if (! $this->canManageAdmins()) {
            foreach (['superadmin', 'admin', 'developer'] as $privilegedRole) {
                unset($roles[$privilegedRole]);
            }
        }

        return $roles;
    }

    private function isPrivilegedUser(User $user): bool
    {
        return $user->inGroup('superadmin', 'admin', 'developer') || $user->can('users.manage-admins');
    }

    /**
     * @return array<int, string>
     */
    private function idleLogoffMap(): array
    {
        $map = [];
        try {
            if ($this->db->tableExists('user_settings')) {
                $rows = $this->db->table('user_settings')
                    ->select('user_id, setting_value')
                    ->where('setting_key', 'IDLE_LOGOFF_ENABLED')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $map[(int) ($row['user_id'] ?? 0)] = (string) ($row['setting_value'] ?? '1');
                }
            }
        } catch (\Throwable $e) {
        }

        return $map;
    }

    public function index(): string
    {
        $profileModel = $this->profileModel();
        $filters = [
            'role'   => (string) ($this->request->getGet('role') ?? ''),
            'active' => (string) ($this->request->getGet('active') ?? ''),
            'search' => (string) ($this->request->getGet('search') ?? ''),
        ];

        $users = $profileModel->getUsersList($filters);

        return view('Setting/Admin/UserManagement/index', [
            'users'             => $users,
            'roles'             => $this->availableRoles(),
            'filters'           => $filters,
            'idle_logoff_map'   => $this->idleLogoffMap(),
            'can_manage_admins' => $this->canManageAdmins(),
        ]);
    }

    public function create(): string
    {
        $profileModel = $this->profileModel();

        return view('Setting/Admin/UserManagement/create', [
            'roles'              => $this->availableRoles(),
            'doctors'            => $profileModel->getActiveDoctors(),
            'nurses'             => $profileModel->getActiveNurses(),
            'selected_doctor_id' => (int) ($this->request->getGet('doctor_id') ?? 0),
            'selected_nurse_id'  => (int) ($this->request->getGet('nurse_id') ?? 0),
        ]);
    }

    public function store()
    {
        $username = trim((string) $this->request->getPost('username'));
        $email = trim((string) $this->request->getPost('email'));
        if ($email === '' && $username !== '') {
            $email = strtolower($username) . '@hospital.local';
            $postData = $this->request->getPost();
            $postData['email'] = $email;
            $this->request->setGlobal('post', $postData);
        }

        $rules = [
            'username'      => 'required|min_length[3]|max_length[30]|regex_match[/^[a-zA-Z0-9._-]+$/]',
            'email'         => 'required|valid_email|max_length[254]',
            'password'      => 'required|min_length[8]',
            'role'          => 'required',
            'person_name'   => 'permit_empty|max_length[120]',
            'phone_no'      => 'permit_empty|regex_match[/^[0-9+()\\s-]{7,20}$/]',
            'doctor_id'     => 'permit_empty|is_natural_no_zero',
            'nurse_id'      => 'permit_empty|is_natural_no_zero',
            'department'    => 'permit_empty|max_length[100]',
            'designation'   => 'permit_empty|max_length[100]',
            'employee_code' => 'permit_empty|max_length[50]',
        ];

        $profileModel = $this->profileModel();

        if (! $this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return view('Setting/Admin/UserManagement/create', [
                    'roles'    => $this->availableRoles(),
                    'doctors'  => $profileModel->getActiveDoctors(),
                    'nurses'   => $profileModel->getActiveNurses(),
                    'errors'   => $this->validator->getErrors(),
                    'formData' => $this->request->getPost(),
                ]);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $role = strtolower((string) $this->request->getPost('role'));
        $allowedRoles = array_keys($this->availableRoles());
        if (! in_array($role, $allowedRoles, true)) {
            $errors = ['role' => 'Invalid role selected.'];
            if ($this->request->isAJAX()) {
                return view('Setting/Admin/UserManagement/create', [
                    'roles'    => $this->availableRoles(),
                    'doctors'  => $profileModel->getActiveDoctors(),
                    'nurses'   => $profileModel->getActiveNurses(),
                    'errors'   => $errors,
                    'formData' => $this->request->getPost(),
                ]);
            }

            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $user = new User();
        $user->username = (string) $this->request->getPost('username');
        $user->email = (string) $this->request->getPost('email');
        $user->password = (string) $this->request->getPost('password');
        $user->active = 1;

        $userModel = model(UserModel::class);
        try {
            if (! $userModel->save($user)) {
                throw new \RuntimeException(implode(' ', $userModel->errors()));
            }
        } catch (\Throwable $e) {
            return view('Setting/Admin/UserManagement/create', [
                'roles'    => $this->availableRoles(),
                'doctors'  => $profileModel->getActiveDoctors(),
                'nurses'   => $profileModel->getActiveNurses(),
                'errors'   => ['user' => $e->getMessage() !== '' ? $e->getMessage() : 'Unable to create user.'],
                'formData' => $this->request->getPost(),
            ]);
        }

        $savedUser = $userModel->find($userModel->getInsertID());
        if ($savedUser !== null) {
            $savedUser->addGroup($role);

            $personName = trim((string) $this->request->getPost('person_name'));
            $phoneNo = trim((string) $this->request->getPost('phone_no'));
            $doctorId = (int) $this->request->getPost('doctor_id');
            $nurseId = (int) $this->request->getPost('nurse_id');
            $department = trim((string) $this->request->getPost('department'));
            $designation = trim((string) $this->request->getPost('designation'));
            $employeeCode = trim((string) $this->request->getPost('employee_code'));

            $profileModel->saveProfile((int) $savedUser->id, [
                'full_name'     => $personName,
                'phone_no'      => $phoneNo,
                'doctor_id'     => $doctorId > 0 ? $doctorId : null,
                'nurse_id'      => $nurseId > 0 ? $nurseId : null,
                'department'    => $department,
                'designation'   => $designation,
                'employee_code' => $employeeCode,
            ]);

            $this->syncIdentityMeta((int) $savedUser->id, $personName, $phoneNo);
            $this->auditClinicalUpdate('user_management', 'create', $savedUser->id, null, [
                'username'      => $savedUser->username,
                'role'          => $role,
                'active'        => 1,
                'doctor_id'     => $doctorId > 0 ? $doctorId : null,
                'nurse_id'      => $nurseId > 0 ? $nurseId : null,
                'department'    => $department,
                'employee_code' => $employeeCode,
            ]);

            // Phase 3: User security alert on new user account creation
            try {
                $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Admin') : 'Admin';
                (new BridgeNotifyService())->sendRuleAdminAlert(
                    'NOTIFY_RULE_USER_SECURITY',
                    'New HMIS User Created',
                    sprintf('Admin %s created user "%s" with role "%s".', $actor, (string) $savedUser->username, $role),
                    ['module' => 'user_security', 'event' => 'user_created', 'target_user_id' => (int) $savedUser->id, 'role' => $role],
                    in_array($role, ['superadmin', 'admin', 'developer'], true) ? 'high' : 'normal'
                );
            } catch (\Throwable $e) {
            }
        }

        if ($this->request->isAJAX()) {
            return view('Setting/Admin/UserManagement/index', [
                'users'   => $profileModel->getUsersList(),
                'roles'   => $this->availableRoles(),
                'message' => 'User created successfully.',
            ]);
        }

        return redirect()
            ->to('setting/admin/user-management')
            ->with('message', 'User created successfully.');
    }

    public function permissions(): string
    {
        $userModel = model(UserModel::class);

        $users = $userModel
            ->withIdentities()
            ->withGroups()
            ->findAll();

        $selectedUserId = (int) $this->request->getGet('user_id');
        $selectedUser = null;
        if ($selectedUserId) {
            $selectedUser = $userModel->withPermissions()->find($selectedUserId);
        }

        $roleContext = $this->rolePermissionContext($selectedUser);

        return view('Setting/Admin/UserManagement/permissions', [
            'users'                => $users,
            'permissions'          => PermissionCatalog::allPermissions(),
            'permissionGroups'     => PermissionCatalog::grouped(),
            'groupedScopes'        => PermissionCatalog::groupedByScope(),
            'selectedUser'         => $selectedUser,
            'selectedRoleTitles'   => $roleContext['titles'],
            'inheritedPermissions' => $roleContext['permissions'],
        ]);
    }

    public function edit(int $userId): string
    {
        $userModel = model(UserModel::class);
        $user = $userModel
            ->withIdentities()
            ->withGroups()
            ->find($userId);

        $profileModel = $this->profileModel();

        if ($user === null) {
            return view('Setting/Admin/UserManagement/index', [
                'users'   => $profileModel->getUsersList(),
                'roles'   => $this->availableRoles(),
                'errors'  => ['User not found.'],
            ]);
        }

        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return view('Setting/Admin/UserManagement/index', [
                'users'   => $profileModel->getUsersList(),
                'roles'   => $this->availableRoles(),
                'errors'  => ['You cannot edit an administrator account.'],
            ]);
        }

        $emailIdentity = $user->getEmailIdentity();
        $email = $emailIdentity ? (string) ($emailIdentity->secret ?? '') : '';
        $profile = $profileModel->getProfile($userId);
        $idleLogoffEnabled = '1';
        try {
            $idleLogoffEnabled = model('App\Models\UserSettings')->getUserSetting($userId, 'IDLE_LOGOFF_ENABLED', '1');
        } catch (\Throwable $e) {
        }

        $approverModel = new \App\Models\UserApproverModel();
        $userApprovers = $approverModel->getApproversForUser($userId);

        return view('Setting/Admin/UserManagement/edit', [
            'user'                => $user,
            'email'               => $email,
            'person_name'         => trim((string) ($profile['full_name'] ?? '')),
            'phone_no'            => trim((string) ($profile['phone_no'] ?? '')),
            'doctor_id'           => (int) ($profile['doctor_id'] ?? 0),
            'nurse_id'            => (int) ($profile['nurse_id'] ?? 0),
            'department'          => trim((string) ($profile['department'] ?? '')),
            'designation'         => trim((string) ($profile['designation'] ?? '')),
            'employee_code'       => trim((string) ($profile['employee_code'] ?? '')),
            'notify_google_email' => trim((string) ($profile['notify_google_email'] ?? '')),
            'notify_role'         => trim((string) ($profile['notify_role'] ?? 'staff')),
            'notify_enabled'      => (int) ($profile['notify_enabled'] ?? 0),
            'notify_synced_at'    => (string) ($profile['notify_synced_at'] ?? ''),
            'eligible_approvers'  => $approverModel->getEligibleApproverUsers(),
            'user_approvers'      => $userApprovers,
            'module_scopes'       => \App\Models\UserApproverModel::MODULE_SCOPES,
            'idle_logoff_enabled' => $idleLogoffEnabled === '0' ? 0 : 1,
            'roles'               => $this->availableRoles(),
            'current_role'        => (string) (($user->getGroups() ?? [])[0] ?? ''),
            'doctors'             => $profileModel->getActiveDoctors(),
            'nurses'              => $profileModel->getActiveNurses(),
        ]);
    }

    public function update(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->withGroups()->find($userId);
        $profileModel = $this->profileModel();

        if ($user === null) {
            return view('Setting/Admin/UserManagement/index', [
                'users'   => $profileModel->getUsersList(),
                'roles'   => $this->availableRoles(),
                'errors'  => ['User not found.'],
            ]);
        }

        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return view('Setting/Admin/UserManagement/index', [
                'users'   => $profileModel->getUsersList(),
                'roles'   => $this->availableRoles(),
                'errors'  => ['You cannot edit an administrator account.'],
            ]);
        }

        $username = trim((string) $this->request->getPost('username'));
        $email = trim((string) $this->request->getPost('email'));
        $personName = trim((string) $this->request->getPost('person_name'));
        $phoneNo = trim((string) $this->request->getPost('phone_no'));
        $doctorId = (int) $this->request->getPost('doctor_id');
        $nurseId = (int) $this->request->getPost('nurse_id');
        $department = trim((string) $this->request->getPost('department'));
        $designation = trim((string) $this->request->getPost('designation'));
        $employeeCode = trim((string) $this->request->getPost('employee_code'));
        $notifyGoogleEmail = strtolower(trim((string) $this->request->getPost('notify_google_email')));
        $notifyRole = strtolower(trim((string) ($this->request->getPost('notify_role') ?: 'staff')));
        if (! in_array($notifyRole, ['admin', 'doctor', 'staff'], true)) {
            $notifyRole = 'staff';
        }
        $notifyEnabled = $this->request->getPost('notify_enabled') ? 1 : 0;
        $password = (string) $this->request->getPost('password');
        $active = $this->request->getPost('active') ? 1 : 0;
        $role = strtolower(trim((string) $this->request->getPost('role')));
        $oldGroups = $user->getGroups() ?? [];
        $oldState = [
            'username' => (string) ($user->username ?? ''),
            'groups'   => $oldGroups,
            'active'   => (int) ($user->active ?? 0),
        ];

        $errors = [];
        if ($username === '' || strlen($username) < 3 || strlen($username) > 30 || preg_match('/\A[a-zA-Z0-9._-]+\z/', $username) !== 1) {
            $errors['username'] = 'Login ID must be 3-30 chars and only letters, numbers, dot (.), hyphen (-), underscore (_).';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Valid email is required.';
        }
        if ($personName !== '' && mb_strlen($personName) > 120) {
            $errors['person_name'] = 'Person name must be maximum 120 characters.';
        }
        if ($phoneNo !== '' && preg_match('/^[0-9+\-()\s]{7,20}$/', $phoneNo) !== 1) {
            $errors['phone_no'] = 'Phone format is invalid.';
        }
        if ($notifyGoogleEmail !== '' && ! filter_var($notifyGoogleEmail, FILTER_VALIDATE_EMAIL)) {
            $errors['notify_google_email'] = 'Mobile Notify Google / Gmail ID must be a valid email address.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if (! array_key_exists($role, $this->availableRoles())) {
            $errors['role'] = 'Invalid role selected.';
        }
        if ($userId === $this->currentUserId() && $active !== 1) {
            $errors['active'] = 'You cannot deactivate your own account.';
        }

        $tables = config('Auth')->tables;
        $usersTable = (string) ($tables['users'] ?? 'users');
        $identitiesTable = (string) ($tables['identities'] ?? 'auth_identities');

        if (empty($errors)) {
            $duplicateUsername = $this->db->table($usersTable)
                ->select('id')
                ->where('username', $username)
                ->where('id !=', $userId)
                ->get(1)
                ->getRowArray();
            if (! empty($duplicateUsername)) {
                $errors['username'] = 'Login ID already used by another user.';
            }

            $duplicateEmail = $this->db->table($identitiesTable)
                ->select('id')
                ->where('type', 'email_password')
                ->where('secret', $email)
                ->where('user_id !=', $userId)
                ->get(1)
                ->getRowArray();
            if (! empty($duplicateEmail)) {
                $errors['email'] = 'Email already used by another user.';
            }
        }

        if (! empty($errors)) {
            return view('Setting/Admin/UserManagement/edit', [
                'user'          => $userModel->withIdentities()->find($userId),
                'email'         => $email,
                'person_name'   => $personName,
                'phone_no'      => $phoneNo,
                'doctor_id'     => $doctorId,
                'nurse_id'      => $nurseId,
                'department'    => $department,
                'designation'   => $designation,
                'employee_code' => $employeeCode,
                'roles'         => $this->availableRoles(),
                'current_role'  => $role,
                'doctors'       => $profileModel->getActiveDoctors(),
                'nurses'        => $profileModel->getActiveNurses(),
                'errors'        => $errors,
                'formData'      => [
                    'username'      => $username,
                    'email'         => $email,
                    'person_name'   => $personName,
                    'phone_no'      => $phoneNo,
                    'doctor_id'     => $doctorId,
                    'nurse_id'      => $nurseId,
                    'department'    => $department,
                    'designation'   => $designation,
                    'employee_code' => $employeeCode,
                    'active'        => $active,
                    'role'          => $role,
                ],
            ]);
        }

        $user->username = $username;
        $user->email = $email;
        $user->active = $active;
        if ($password !== '') {
            $user->password = $password;
        }

        $userModel->save($user);
        $user->syncGroups($role);

        $profileModel->saveProfile($userId, [
            'full_name'     => $personName,
            'phone_no'      => $phoneNo,
            'doctor_id'     => $doctorId > 0 ? $doctorId : null,
            'nurse_id'      => $nurseId > 0 ? $nurseId : null,
            'department'    => $department,
            'designation'   => $designation,
            'employee_code' => $employeeCode,
        ]);

        $syncNote = '';
        if ($this->db->fieldExists('notify_google_email', 'user_profiles')) {
            $notifyUpdate = [
                'notify_google_email' => $notifyGoogleEmail !== '' ? $notifyGoogleEmail : null,
                'notify_role'         => $notifyRole,
                'notify_enabled'      => $notifyGoogleEmail !== '' ? $notifyEnabled : 0,
            ];

            if ($notifyGoogleEmail !== '') {
                $notifySvc = new BridgeNotifyService();
                $hmisUserCode = $employeeCode !== '' ? $employeeCode : ($username !== '' ? $username : 'USER_' . $userId);
                $displayName = $personName !== '' ? $personName : $username;
                $syncRes = $notifySvc->linkUser($hmisUserCode, $displayName, $notifyGoogleEmail, $notifyRole, (bool) $notifyEnabled);
                if (($syncRes['ok'] ?? false) === true) {
                    $notifyUpdate['notify_synced_at'] = date('Y-m-d H:i:s');
                    $syncNote = ' Mobile Notify synced to Bridge.';
                } else {
                    $syncNote = ' Mobile Notify saved locally (Bridge sync pending: ' . ($syncRes['message'] ?? 'unreachable') . ').';
                }
            }

            $profileModel->saveNotifySettings($userId, $notifyUpdate);
        }

        // Save optional Primary Department Approver mapping from Edit User form
        $primaryApproverId = (int) ($this->request->getPost('primary_approver_user_id') ?? 0);
        $primaryApproverScope = strtolower(trim((string) ($this->request->getPost('primary_approver_scope') ?: 'all')));
        if ($primaryApproverId > 0 && $primaryApproverId !== $userId && $this->db->tableExists('hmis_user_approvers')) {
            (new \App\Models\UserApproverModel())->saveMapping(
                $userId,
                $primaryApproverId,
                $primaryApproverScope,
                true,
                true,
                1,
                $this->currentUserId()
            );
        }

        $this->syncIdentityMeta($userId, $personName, $phoneNo);

        // Save per-user Idle Auto Log-off preference (1 = enabled, 0 = disabled)
        $idleLogoffEnabled = $this->request->getPost('idle_logoff_enabled') ? '1' : '0';
        try {
            model('App\Models\UserSettings')->setUserSetting($userId, 'IDLE_LOGOFF_ENABLED', $idleLogoffEnabled);
        } catch (\Throwable $e) {
        }

        $this->auditClinicalUpdate('user_management', 'update', $userId, $oldState, [
            'username'            => $username,
            'groups'              => [$role],
            'active'              => $active,
            'idle_logoff_enabled' => $idleLogoffEnabled,
            'doctor_id'           => $doctorId > 0 ? $doctorId : null,
            'nurse_id'            => $nurseId > 0 ? $nurseId : null,
            'department'          => $department,
            'employee_code'       => $employeeCode,
        ]);

        if ($active !== 1) {
            (new UserSessionRegistry($this->db))->revokeUser($userId, $this->currentUserId(), 'account_deactivated');
        }

        return view('Setting/Admin/UserManagement/index', [
            'users'             => $profileModel->getUsersList(),
            'roles'             => $this->availableRoles(),
            'idle_logoff_map'   => $this->idleLogoffMap(),
            'can_manage_admins' => $this->canManageAdmins(),
            'message'           => 'User updated successfully.' . $syncNote,
        ]);
    }

    public function resetPasswordForm(int $userId): string
    {
        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);

        if ($user === null) {
            return $this->renderUserListView([
                'errors' => ['User not found.'],
            ]);
        }

        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->renderUserListView([
                'errors' => ['You cannot reset an administrator password.'],
            ]);
        }

        return view('Setting/Admin/UserManagement/reset_password', [
            'user' => $user,
        ]);
    }

    public function resetPassword(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->withGroups()->find($userId);
        if ($user === null) {
            return $this->renderUserListView([
                'errors' => ['User not found.'],
            ]);
        }
        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->renderUserListView([
                'errors' => ['You cannot reset an administrator password.'],
            ]);
        }

        $password = trim((string) $this->request->getPost('password'));
        $passwordConfirm = trim((string) $this->request->getPost('password_confirm'));
        $errors = [];

        if (preg_match('/^\d{6}$/', $password) !== 1) {
            $errors['password'] = 'Temporary PIN must be exactly 6 digits.';
        }

        if (! hash_equals($password, $passwordConfirm)) {
            $errors['password_confirm'] = 'PIN and confirm PIN do not match.';
        }

        if (! empty($errors)) {
            return view('Setting/Admin/UserManagement/reset_password', [
                'user' => $user,
                'errors' => $errors,
            ]);
        }

        $tables = config('Auth')->tables;
        $identitiesTable = (string) ($tables['identities'] ?? 'auth_identities');
        if (! $this->db->tableExists($identitiesTable)) {
            return $this->renderUserListView([
                'errors' => ['Auth identity table not found.'],
            ]);
        }

        $identity = $this->db->table($identitiesTable)
            ->select('id')
            ->where('user_id', $userId)
            ->where('type', 'email_password')
            ->get(1)
            ->getRowArray();

        if (empty($identity['id'])) {
            return $this->renderUserListView([
                'errors' => ['User login identity not found.'],
            ]);
        }

        $this->db->table($identitiesTable)
            ->where('id', (int) $identity['id'])
            ->update([
                'secret2' => password_hash($password, PASSWORD_DEFAULT),
                'force_reset' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        // Phase 3: User security alert on password reset
        try {
            $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Admin') : 'Admin';
            (new BridgeNotifyService())->sendRuleAdminAlert(
                'NOTIFY_RULE_USER_SECURITY',
                'User Password Reset',
                sprintf('Admin %s reset password / temporary PIN for user "%s" (ID #%d).', $actor, (string) ($user->username ?? $userId), $userId),
                ['module' => 'user_security', 'event' => 'password_reset', 'target_user_id' => $userId],
                'high'
            );
        } catch (\Throwable $e) {
        }
        (new UserSessionRegistry($this->db))->revokeUser($userId, $this->currentUserId(), 'password_reset');
        $this->auditClinicalUpdate('user_management', 'password_reset', $userId, null, ['force_reset' => 1]);

        return $this->renderUserListView([
            'message' => 'Temporary 6-digit PIN set successfully. User must change password on next login.',
        ]);
    }

    private function renderUserListView(array $extra = []): string
    {
        return view('Setting/Admin/UserManagement/index', array_merge([
            'users'             => $this->profileModel()->getUsersList(),
            'roles'             => $this->availableRoles(),
            'idle_logoff_map'   => $this->idleLogoffMap(),
            'can_manage_admins' => $this->canManageAdmins(),
        ], $extra));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeIdentityExtra($extra): array
    {
        if (is_array($extra)) {
            return $extra;
        }
        if (is_string($extra) && trim($extra) !== '') {
            $decoded = json_decode($extra, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return [];
    }

    private function syncIdentityMeta(int $userId, string $personName, string $phoneNo): void
    {
        $tables = config('Auth')->tables;
        $identitiesTable = (string) ($tables['identities'] ?? 'auth_identities');
        if (! $this->db->tableExists($identitiesTable)) {
            return;
        }

        $row = $this->db->table($identitiesTable)
            ->select('id,extra')
            ->where('user_id', $userId)
            ->where('type', 'email_password')
            ->get(1)
            ->getRowArray();

        if (empty($row) || empty($row['id'])) {
            return;
        }

        $payload = $this->decodeIdentityExtra($row['extra'] ?? null);
        if ($personName === '') {
            unset($payload['full_name']);
        } else {
            $payload['full_name'] = $personName;
        }

        if ($phoneNo === '') {
            unset($payload['phone_no']);
        } else {
            $payload['phone_no'] = $phoneNo;
        }

        $this->db->table($identitiesTable)
            ->where('id', (int) $row['id'])
            ->update([
                'extra' => empty($payload) ? null : json_encode($payload, JSON_UNESCAPED_UNICODE),
            ]);
    }

    public function savePermissions()
    {
        $rules = [
            'user_id' => 'required|is_natural_no_zero',
        ];

        if (! $this->validate($rules)) {
            if ($this->request->isAJAX()) {
                $users = model(UserModel::class)
                    ->withIdentities()
                    ->withGroups()
                    ->findAll();

                return view('Setting/Admin/UserManagement/permissions', [
                    'users' => $users,
                    'permissions' => setting('AuthGroups.permissions'),
                    'selectedUser' => null,
                    'errors' => $this->validator->getErrors(),
                ]);
            }

            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $userId = (int) $this->request->getPost('user_id');
        $permissions = (array) $this->request->getPost('permissions');
        $permissions = array_values(array_filter(array_map('strtolower', $permissions)));

        $allowedPermissions = array_keys(setting('AuthGroups.permissions'));
        $permissions = array_values(array_intersect($permissions, $allowedPermissions));

        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);
        if ($user === null) {
            $errors = ['user_id' => 'User not found.'];
            if ($this->request->isAJAX()) {
                $users = $userModel
                    ->withIdentities()
                    ->withGroups()
                    ->findAll();

                return view('Setting/Admin/UserManagement/permissions', [
                    'users' => $users,
                    'permissions' => setting('AuthGroups.permissions'),
                    'selectedUser' => null,
                    'errors' => $errors,
                ]);
            }

            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $oldPermissions = $userModel->withPermissions()->find($userId)?->getPermissions() ?? [];
        $user->syncPermissions(...$permissions);
        $this->auditClinicalUpdate('user_management', 'permissions', $userId, $oldPermissions, $permissions);

        // Phase 3: User security alert on additional permissions modified
        try {
            $actor = function_exists('auth') && auth()->loggedIn() ? (string) (auth()->user()->username ?? 'Admin') : 'Admin';
            (new BridgeNotifyService())->sendRuleAdminAlert(
                'NOTIFY_RULE_USER_SECURITY',
                'User Permissions Modified',
                sprintf('Admin %s updated direct permissions for user "%s" (%d permission(s) assigned).', $actor, (string) ($user->username ?? $userId), count($permissions)),
                ['module' => 'user_security', 'event' => 'permissions_updated', 'target_user_id' => $userId, 'count' => count($permissions)],
                'high'
            );
        } catch (\Throwable $e) {
        }

        if ($this->request->isAJAX()) {
            $users = $userModel
                ->withIdentities()
                ->withGroups()
                ->findAll();

            $selectedUser = $userModel->withPermissions()->find($userId);
            $roleContext = $this->rolePermissionContext($selectedUser);

            return view('Setting/Admin/UserManagement/permissions', [
                'users'                => $users,
                'permissions'          => PermissionCatalog::allPermissions(),
                'permissionGroups'     => PermissionCatalog::grouped(),
                'groupedScopes'        => PermissionCatalog::groupedByScope(),
                'selectedUser'         => $selectedUser,
                'selectedRoleTitles'   => $roleContext['titles'],
                'inheritedPermissions' => $roleContext['permissions'],
                'message'              => 'Permissions updated successfully.',
            ]);
        }

        return redirect()
            ->to('setting/admin/user-management/permissions?user_id=' . $userId)
            ->with('message', 'Permissions updated successfully.');
    }

    /**
     * @return array{titles: list<string>, permissions: list<string>}
     */
    private function rolePermissionContext(?User $user): array
    {
        if ($user === null) {
            return ['titles' => [], 'permissions' => []];
        }

        $groups = (array) setting('AuthGroups.groups');
        $matrix = (array) setting('AuthGroups.matrix');
        $rawGrants = [];
        $roleTitles = [];

        foreach ($user->getGroups() ?? [] as $role) {
            $roleTitles[] = (string) ($groups[$role]['title'] ?? $role);
            foreach ($matrix[$role] ?? [] as $grant) {
                $rawGrants[] = (string) $grant;
            }
        }

        return [
            'titles'      => array_values(array_unique($roleTitles)),
            'permissions' => PermissionCatalog::expand($rawGrants),
        ];
    }

    public function sessions(): string
    {
        $registry = new UserSessionRegistry($this->db);
        $registry->cleanup();
        $rows = $registry->onlineUsers();
        foreach ($rows as &$row) {
            $meta = $this->decodeIdentityExtra($row['extra'] ?? null);
            $row['person_name'] = trim((string) ($meta['full_name'] ?? ''));
            unset($row['extra']);
        }
        unset($row);

        return view('Setting/Admin/UserManagement/sessions', [
            'sessions' => $rows,
            'current_user_id' => $this->currentUserId(),
        ]);
    }

    public function toggleIdleLogoff(int $userId)
    {
        $user = model(UserModel::class)->withGroups()->find($userId);
        if ($user === null) {
            return $this->response->setJSON([
                'success'    => 0,
                'error_text' => 'User not found.',
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }
        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->response->setJSON([
                'success'    => 0,
                'error_text' => 'You cannot modify an administrator account.',
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        $settingsModel = model('App\Models\UserSettings');
        $current = $settingsModel->getUserSetting($userId, 'IDLE_LOGOFF_ENABLED', '1');
        $newVal = ($current === '0') ? '1' : '0';
        $settingsModel->setUserSetting($userId, 'IDLE_LOGOFF_ENABLED', $newVal);

        $this->auditClinicalUpdate(
            'user_management',
            'idle_logoff_enabled',
            $userId,
            $current,
            $newVal,
            null,
            'Per-user Auto Log-off toggled in User Management'
        );

        return $this->response->setJSON([
            'success'  => 1,
            'enabled'  => (int) $newVal,
            'message'  => 'Auto Log-off ' . ($newVal === '1' ? 'enabled' : 'disabled') . ' for ' . ($user->username ?? 'user') . '. Refresh browser to apply.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function forceLogout(int $userId)
    {
        if ($userId === $this->currentUserId()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Use Sign Out to end your own session.']);
        }

        $user = model(UserModel::class)->withGroups()->find($userId);
        if ($user === null) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'User not found.']);
        }
        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->response->setStatusCode(403)->setJSON(['update' => 0, 'error_text' => 'You cannot log out an administrator.']);
        }

        $count = (new UserSessionRegistry($this->db))->revokeUser($userId, $this->currentUserId());
        $this->auditClinicalUpdate('user_management', 'force_logout', $userId, null, ['sessions_revoked' => $count]);

        return $this->response->setJSON([
            'update' => 1,
            'error_text' => $count > 0 ? 'User session ended.' : 'No active session found.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    public function delete(int $userId)
    {
        if ($userId === $this->currentUserId()) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'You cannot delete your own account.']);
        }

        $userModel = model(UserModel::class);
        $user = $userModel->withGroups()->find($userId);
        if ($user === null) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'User not found.']);
        }
        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->response->setStatusCode(403)->setJSON(['update' => 0, 'error_text' => 'You cannot delete an administrator.']);
        }

        // Deactivate first to ensure no lingering access
        $user->active = 0;
        $userModel->save($user);

        (new UserSessionRegistry($this->db))->revokeUser($userId, $this->currentUserId(), 'account_deleted');
        $this->auditClinicalUpdate('user_management', 'delete', $userId, [
            'username' => $user->username,
            'groups'   => $user->getGroups() ?? [],
        ], ['deleted' => true, 'soft_delete' => true]);

        if (! $userModel->delete($userId)) {
            return $this->response->setJSON(['update' => 0, 'error_text' => 'Unable to delete user.']);
        }

        return $this->response->setJSON([
            'update'     => 1,
            'error_text' => 'User deactivated and removed from active list.',
            'csrfName'   => csrf_token(),
            'csrfHash'   => csrf_hash(),
        ]);
    }

    public function toggleStatus(int $userId)
    {
        if ($userId === $this->currentUserId()) {
            return $this->response->setStatusCode(400)->setJSON([
                'success'    => 0,
                'error_text' => 'You cannot deactivate your own account.',
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        $userModel = model(UserModel::class);
        $user = $userModel->withGroups()->find($userId);
        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success'    => 0,
                'error_text' => 'User not found.',
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'    => 0,
                'error_text' => 'You cannot change the status of an administrator account.',
                'csrfName'   => csrf_token(),
                'csrfHash'   => csrf_hash(),
            ]);
        }

        $newActive = (int) ($user->active ?? 0) === 1 ? 0 : 1;
        $user->active = $newActive;
        $userModel->save($user);

        if ($newActive === 0) {
            (new UserSessionRegistry($this->db))->revokeUser($userId, $this->currentUserId(), 'account_deactivated');
        }

        $this->auditClinicalUpdate('user_management', 'status_toggle', $userId, [
            'active' => 1 - $newActive,
        ], [
            'active' => $newActive,
        ]);

        return $this->response->setJSON([
            'success'    => 1,
            'active'     => $newActive,
            'message'    => $newActive === 1 ? 'User activated successfully.' : 'User deactivated and active session revoked.',
            'csrfName'   => csrf_token(),
            'csrfHash'   => csrf_hash(),
        ]);
    }

    /**
     * Admin UI: Link Staff Gmail to E-Atria HMS Notify Mobile App.
     */
    public function mobileNotify(): string
    {
        $profileModel = $this->profileModel();
        $users = $profileModel->getUsersList(['active' => '1']);
        $notifySvc = new BridgeNotifyService();
        $approverModel = new \App\Models\UserApproverModel();
        $grantModel = new \App\Models\RecordAccessGrantModel();

        $approvalLogs = [];
        if ($this->db->tableExists('hmis_approval_logs')) {
            $approvalLogs = $this->db->table('hmis_approval_logs')
                ->orderBy('id', 'DESC')
                ->limit(60)
                ->get()
                ->getResultArray();
        }

        $activityLogs = [];
        if ($this->db->tableExists('clinical_audit_trail')) {
            $activityLogs = $this->db->table('clinical_audit_trail cat')
                ->select('cat.*, u.username as actor_username, p.full_name as actor_name')
                ->join('users u', 'u.id = CAST(cat.user_id AS UNSIGNED)', 'left', false)
                ->join('user_profiles p', 'p.user_id = u.id', 'left')
                ->whereIn('cat.module', ['billing_charges', 'mobile_record_grant', 'user_management', 'nabh_break_glass'])
                ->orderBy('cat.id', 'DESC')
                ->limit(60)
                ->get()
                ->getResultArray();
        }

        return view('Setting/Admin/UserManagement/mobile_notify', [
            'users'             => $users,
            'bridge_config'     => $notifySvc->getConfigurationSummary(),
            'rules_config'      => $notifySvc->getRulesConfig(),
            'eligible_approvers'=> $approverModel->getEligibleApproverUsers(),
            'approver_mappings' => $approverModel->getAllMappings(),
            'module_scopes'     => \App\Models\UserApproverModel::MODULE_SCOPES,
            'active_grants'     => $grantModel->getActiveGrantsList(100),
            'approval_logs'     => $approvalLogs,
            'activity_logs'     => $activityLogs,
        ]);
    }

    /**
     * AJAX: Save a User -> Department Approver mapping.
     */
    public function saveApproverMapping()
    {
        $staffUserId = (int) ($this->request->getPost('user_id') ?? 0);
        $approverUserId = (int) ($this->request->getPost('approver_user_id') ?? 0);
        $moduleScope = strtolower(trim((string) ($this->request->getPost('module_scope') ?: 'all')));
        $canApprove = (int) ($this->request->getPost('can_approve') ?? 1) === 1;
        $receiveAlerts = (int) ($this->request->getPost('receive_alerts') ?? 1) === 1;
        $priority = (int) ($this->request->getPost('priority') ?? 1);

        if ($staffUserId <= 0 || $approverUserId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'Please select both a Staff User and a Department Approver.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($staffUserId === $approverUserId) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'A user cannot be assigned as their own approver.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $saved = (new \App\Models\UserApproverModel())->saveMapping(
            $staffUserId,
            $approverUserId,
            $moduleScope,
            $canApprove,
            $receiveAlerts,
            $priority,
            $this->currentUserId()
        );

        return $this->response->setStatusCode($saved ? 200 : 500)->setJSON([
            'ok'       => $saved,
            'message'  => $saved ? 'Department approver mapping saved.' : 'Unable to save approver mapping.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * AJAX: Delete a User -> Department Approver mapping.
     */
    public function deleteApproverMapping(int $mappingId)
    {
        $deleted = $mappingId > 0 && (bool) (new \App\Models\UserApproverModel())->delete($mappingId);

        return $this->response->setJSON([
            'ok'       => $deleted,
            'message'  => $deleted ? 'Approver mapping removed.' : 'Mapping not found.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * AJAX: Save Notification Rules & Approval Threshold Limits into hospital_setting.
     */
    public function saveMobileNotifyRules()
    {
        $discountLimit = (float) ($this->request->getPost('discount_limit') ?? 500);
        $refundLimit = (float) ($this->request->getPost('refund_limit') ?? 1000);
        $oldReportDays = (int) ($this->request->getPost('old_report_days') ?? 0);
        $rulesPost = $this->request->getPost('rules');
        $rulesMap = is_array($rulesPost) ? $rulesPost : [];

        $notifySvc = new BridgeNotifyService();
        $saved = $notifySvc->saveRulesConfig([
            'discount_limit'  => $discountLimit,
            'refund_limit'    => $refundLimit,
            'old_report_days' => $oldReportDays,
            'rules'           => $rulesMap,
        ]);

        if ($saved) {
            $this->auditClinicalUpdate('user_management', 'mobile_notify_rules', 0, null, [
                'discount_limit' => $discountLimit,
                'refund_limit'   => $refundLimit,
                'enabled_rules'  => array_keys(array_filter($rulesMap)),
            ]);
        }

        return $this->response->setStatusCode($saved ? 200 : 500)->setJSON([
            'ok'       => $saved,
            'message'  => $saved ? 'Notification rules and approval thresholds saved.' : 'Failed to save notification rules.',
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }

    /**
     * AJAX: Save a staff member's mobile notification settings locally and sync to abdm-bridge.e-atria.in.
     */
    public function saveMobileNotify(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->withGroups()->find($userId);
        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'       => false,
                'message'  => 'User not found.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        if ($this->isPrivilegedUser($user) && ! $this->canManageAdmins()) {
            return $this->response->setStatusCode(403)->setJSON([
                'ok'       => false,
                'message'  => 'You cannot modify an administrator account.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $googleEmail = strtolower(trim((string) $this->request->getPost('notify_google_email')));
        $notifyRole = strtolower(trim((string) ($this->request->getPost('notify_role') ?: 'staff')));
        if (! in_array($notifyRole, ['admin', 'doctor', 'staff'], true)) {
            $notifyRole = 'staff';
        }
        $isActive = (int) ($this->request->getPost('notify_enabled') ?? 0) === 1;

        if ($googleEmail === '' || ! filter_var($googleEmail, FILTER_VALIDATE_EMAIL)) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'Please enter a valid Google / Gmail address.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $profileModel = $this->profileModel();
        $profile = $profileModel->getProfile($userId) ?? [];
        $hmisUserCode = trim((string) ($profile['employee_code'] ?? ''));
        if ($hmisUserCode === '') {
            $hmisUserCode = trim((string) ($user->username ?? '')) ?: ('USER_' . $userId);
        }
        $displayName = trim((string) ($profile['full_name'] ?? ''));
        if ($displayName === '') {
            $displayName = trim((string) ($user->username ?? ('User ' . $userId)));
        }

        $notifySvc = new BridgeNotifyService();
        $bridgeRes = $notifySvc->linkUser($hmisUserCode, $displayName, $googleEmail, $notifyRole, $isActive);
        $synced = ($bridgeRes['ok'] ?? false) === true;
        $syncedAt = $synced ? date('Y-m-d H:i:s') : ($profile['notify_synced_at'] ?? null);

        $profileModel->saveNotifySettings($userId, [
            'notify_google_email' => $googleEmail,
            'notify_role'         => $notifyRole,
            'notify_enabled'      => $isActive ? 1 : 0,
            'notify_synced_at'    => $syncedAt,
        ]);

        $this->auditClinicalUpdate('user_management', 'mobile_notify_link', $userId, null, [
            'hmis_user_id' => $hmisUserCode,
            'google_email' => $googleEmail,
            'notify_role'  => $notifyRole,
            'is_active'    => $isActive,
            'synced'       => $synced,
        ]);

        return $this->response->setJSON([
            'ok'        => true,
            'synced'    => $synced,
            'synced_at' => $syncedAt,
            'message'   => $synced
                ? 'Saved and synced with abdm-bridge.e-atria.in.'
                : 'Saved locally, but Bridge sync failed: ' . ($bridgeRes['message'] ?? 'Unknown error'),
            'csrfName'  => csrf_token(),
            'csrfHash'  => csrf_hash(),
        ]);
    }

    /**
     * AJAX: Send a high-priority test notification to a linked staff user via abdm-bridge.e-atria.in.
     */
    public function sendTestMobileNotify(int $userId)
    {
        $userModel = model(UserModel::class);
        $user = $userModel->find($userId);
        if ($user === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'       => false,
                'message'  => 'User not found.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $profile = $this->profileModel()->getProfile($userId) ?? [];
        $googleEmail = strtolower(trim((string) ($profile['notify_google_email'] ?? '')));
        if ($googleEmail === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'       => false,
                'message'  => 'Save a Google / Gmail ID for this user before sending a test notification.',
                'csrfName' => csrf_token(),
                'csrfHash' => csrf_hash(),
            ]);
        }

        $hospitalName = defined('H_Name') && H_Name !== '' ? (string) H_Name : 'Hospital HMIS';
        $actor = function_exists('auth') && auth()->loggedIn()
            ? (string) (auth()->user()->username ?? 'Admin')
            : 'Admin';

        $notifySvc = new BridgeNotifyService();
        $res = $notifySvc->sendNotification([
            'google_email'       => $googleEmail,
            'category'           => 'alert',
            'priority'           => 'high',
            'title'              => 'Test Notification — ' . $hospitalName,
            'body'               => 'Hello! This is a test push from ' . $hospitalName . ' triggered by ' . $actor . ' at ' . date('d-M-Y H:i') . '.',
            'payload'            => [
                'module'       => 'user_management',
                'event'        => 'test_notification',
                'hmis_user_id' => (string) ($profile['employee_code'] ?: ($user->username ?? $userId)),
            ],
            'expires_in_seconds' => 3600,
        ]);

        return $this->response->setStatusCode(($res['ok'] ?? false) ? 200 : 502)->setJSON([
            'ok'       => (bool) ($res['ok'] ?? false),
            'message'  => ($res['ok'] ?? false)
                ? 'Test notification sent to ' . $googleEmail . '.'
                : 'Bridge delivery failed: ' . ($res['message'] ?? 'Unknown error'),
            'data'     => $res['data'] ?? null,
            'csrfName' => csrf_token(),
            'csrfHash' => csrf_hash(),
        ]);
    }
}
