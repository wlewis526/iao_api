<?php

//use App\Models\WpUser;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    //$wpUser = WpUser::first();
    //echo json_encode($wpUser);
    return view('welcome');
});
