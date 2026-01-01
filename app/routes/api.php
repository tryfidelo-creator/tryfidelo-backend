<?php

use App\Utils\Router;

// Authentication Routes
Router::post('/auth/register', 'AuthController@register');
Router::post('/auth/login', 'AuthController@login');
Router::post('/auth/logout', 'AuthController@logout');
Router::post('/auth/refresh', 'AuthController@refresh');
Router::post('/auth/verify-email', 'AuthController@verifyEmail');
Router::post('/auth/forgot-password', 'AuthController@forgotPassword');
Router::post('/auth/reset-password', 'AuthController@resetPassword');
Router::post('/auth/seed', 'AuthController@seed');

// Health Check
Router::get('/health', function() {
    \App\Utils\Response::success(['status' => 'ok'], 200, 'API is running');
});

