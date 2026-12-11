<?php
declare(strict_types=1);

function require_auth(): void
{
    if (!current_user()) redirect('/auth/login.php');
}
function require_guest(): void
{
    if (current_user()) redirect('/dashboard/');
}
