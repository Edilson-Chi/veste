<?php

return [

    // Deliberately identical for a wrong password and an unknown email so the
    // form never reveals which accounts exist (FR006-LS006).
    'failed' => 'Email or password is incorrect.',

    'password' => 'The provided password is incorrect.',

    'throttle' => 'Too many failed login attempts. Try again in :minutes min.',

];
