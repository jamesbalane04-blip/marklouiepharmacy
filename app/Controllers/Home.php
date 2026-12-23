<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\BranchModel;
use App\Libraries\AccessControl;

class Home extends BaseController
{
    public function index()
    {
        helper('form');

        if (session()->get('user_id') !== null) {
            $user = (new UserModel())
                ->where('id', session()->get('user_id'))
                ->where('is_active', 1)
                ->first();

            if ($user === null) {
                session()->destroy();

                return redirect()->to('/')->with('error', 'Your account is disabled. Contact an owner for assistance.');
            }

            return redirect()->to((new AccessControl())->dashboardPath($user['role']));
        }

        return view('welcome_message', [
            'ownerSetup' => (new UserModel())->countAllResults() === 0,
            'branches'   => (new BranchModel())->orderBy('name', 'ASC')->findAll(),
            'defaultBranchId' => (new BranchModel())->orderBy('id', 'ASC')->first()['id'] ?? null,
            'error'      => session()->getFlashdata('error'),
            'success'    => session()->getFlashdata('success'),
            'errors'     => session()->getFlashdata('errors') ?? [],
        ]);
    }

    public function dashboard()
    {
        $user = (new UserModel())
            ->where('id', session()->get('user_id'))
            ->where('is_active', 1)
            ->first();

        if ($user === null) {
            session()->destroy();

            return redirect()->to('/');
        }

        return redirect()->to((new AccessControl())->dashboardPath($user['role']));
    }
}
