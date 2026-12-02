<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        if (auth()->loggedIn()) {
            return redirect()->to('/dashboard');
        }

        $host = strtolower($this->request->getUri()->getHost());

        return redirect()->to($host === 'cuti.ruangrp.site' ? '/cuti/masuk' : '/login');
    }
}
