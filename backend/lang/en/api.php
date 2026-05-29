<?php

return [

    'auth' => [
        'register_success'     => 'Registration successful',
        'login_success'        => 'Login successful',
        'invalid_credentials'  => 'Invalid credentials or account is inactive',
        'token_refreshed'      => 'Token refreshed',
        'token_refresh_failed' => 'Token cannot be refreshed. Please login again.',
        'logout_success'       => 'Logged out successfully',
        'profile_retrieved'    => 'User profile retrieved',
    ],

    'drinks' => [
        'retrieved' => 'Drinks retrieved',
        'show'      => 'Drink retrieved',
        'created'   => 'Drink created',
        'updated'   => 'Drink updated',
        'deleted'   => 'Drink deleted',
    ],

    'ingredients' => [
        'retrieved' => 'Ingredients retrieved',
        'show'      => 'Ingredient retrieved',
        'created'   => 'Ingredient created',
        'updated'   => 'Ingredient updated',
        'deleted'   => 'Ingredient deleted',
    ],

    'contact' => [
        'submitted' => 'Contact form submitted successfully',
    ],

    'errors' => [
        'server'        => 'An unexpected error occurred. Please try again later.',
        'unauthorized'  => 'Unauthorized. Please login to continue.',
        'forbidden'     => 'You do not have permission to perform this action.',
        'not_found'     => 'The requested resource was not found.',
        'validation'    => 'The given data was invalid.',
        'token_expired' => 'Your session has expired. Please login again.',
        'token_invalid' => 'Invalid token. Please login again.',
    ],

];
