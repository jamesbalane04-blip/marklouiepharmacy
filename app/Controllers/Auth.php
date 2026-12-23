<?php

namespace App\Controllers;

use App\Libraries\AccessControl;
use App\Models\BranchModel;
use App\Models\UserModel;
use CodeIgniter\Database\Exceptions\DatabaseException;

class Auth extends BaseController
{
    public function register()
    {
        helper('form');

        if ((new UserModel())->countAllResults() > 0) {
            return redirect()->to('/')->with('error', 'Registration is closed. Ask the owner to create your account.');
        }

        return view('owner_setup', [
            'errors' => session()->getFlashdata('errors') ?? [],
            'error'  => session()->getFlashdata('error'),
        ]);
    }

    public function createOwner()
    {
        $users = new UserModel();
        if ($users->countAllResults() > 0) {
            return redirect()->to('/')->with('error', 'Registration is closed. Ask the owner to create your account.');
        }

        $rules = [
            'username'         => 'required|min_length[3]|max_length[50]|regex_match[/\\A[A-Za-z0-9._-]+\\z/]',
            'password'         => 'required|min_length[12]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/register')->with('errors', $this->validator->getErrors());
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $db = db_connect();
        $db->transBegin();
        if ($users->countAllResults() > 0) {
            $db->transRollback();

            return redirect()->to('/')->with('error', 'Registration is closed. Ask the owner to create your account.');
        }

        $defaultBranch = (new BranchModel())->orderBy('id', 'ASC')->first();
        if ($defaultBranch === null) {
            $db->transRollback();

            return redirect()->to('/register')->with('error', 'No branch is available. Please contact support.');
        }

        try {
            $created = $users->insert([
                'username'      => $username,
                'password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
                'role'          => 'owner',
                'branch_id'     => $defaultBranch['id'],
                'is_active'     => 1,
                'owner_marker'  => 'owner',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (DatabaseException $exception) {
            $db->transRollback();
            log_message('error', 'Owner account creation failed: {message}', ['message' => $exception->getMessage()]);

            return redirect()->to('/register')->with('error', 'The owner account could not be created. Please check the details and try again.');
        }

        if ($created === false || $db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to('/register')->with('error', 'The owner account could not be created. Please check the details and try again.');
        }

        $userId = (int) $users->getInsertID();
        $assignmentInserted = $db->table('user_branch_assignments')->insert([
            'user_id'    => $userId,
            'branch_id'  => (int) $defaultBranch['id'],
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        if ($assignmentInserted === false || $db->transStatus() === false) {
            $db->transRollback();

            return redirect()->to('/register')->with('error', 'The owner account could not be created. Please check the details and try again.');
        }

        $db->transCommit();
        $user = $users->find($userId);
        session()->regenerate(true);
        session()->set([
            'user_id'   => $user['id'],
            'username'  => $user['username'],
            'user_role' => $user['role'],
            'branch_id' => $user['branch_id'],
        ]);
        (new AccessControl())->log('owner.registered', 'user', $userId, ['role' => 'owner']);
        session()->setFlashdata('owner_just_created', true);

        return redirect()->to('/owner-created');
    }

    public function ownerCreated()
    {
        if (
            session()->get('user_id') === null
            || session()->get('user_role') !== 'owner'
            || (new UserModel())->where('id', session()->get('user_id'))->where('is_active', 1)->first() === null
            || session()->getFlashdata('owner_just_created') !== true
        ) {
            return redirect()->to(session()->get('user_role') === 'owner' ? '/owner' : '/');
        }

        helper('form');

        return view('owner_created');
    }

    public function login()
    {
        $rules = [
            'username'  => 'required|max_length[254]',
            'password'  => 'required|max_length[72]',
            'branch_id' => 'required|is_natural_no_zero',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/')->with('errors', $this->validator->getErrors());
        }

        $username = strtolower(trim((string) $this->request->getPost('username')));
        $user = (new UserModel())->where('username', $username)->first();
        if ($user === null || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->to('/')->with('error', 'The username or password you entered is incorrect.');
        }
        if ((int) $user['is_active'] !== 1) {
            return redirect()->to('/')->with('error', 'This account is disabled. Please contact an owner for assistance.');
        }

        $selectedBranchId = (int) $this->request->getPost('branch_id');
        $selectedBranch = (new BranchModel())->find($selectedBranchId);
        if ($selectedBranch === null || ! (new AccessControl())->canAccessBranch($user, $selectedBranchId)) {
            return redirect()->to('/')->with('error', 'You do not have access to the selected branch.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id'   => $user['id'],
            'username'  => $user['username'],
            'user_role' => $user['role'],
            'branch_id' => $selectedBranch['id'],
        ]);
        (new AccessControl())->log('auth.password_login', 'user', (int) $user['id']);
        return redirect()->to((new AccessControl())->dashboardPath($user['role']));
    }

    public function forgotPassword()
    {
        return view('forgot_password');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/');
    }
}
