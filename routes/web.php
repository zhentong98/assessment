<?php

use Illuminate\Support\Facades\Route;

// 纯 API 项目:首页直接跳转到 API 文档 / API-only project: redirect home to the API docs
Route::get('/', fn () => redirect('/docs/api'));
