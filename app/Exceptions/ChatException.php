<?php
namespace App\Exceptions;

use Exception;

/*
 * Mark's chat server doesn't use Nelson's special response format. It just throws vanilla Exceptions on error.
 * Making this wrapper class in case of future problems with the output format.
 */
class ChatException extends Exception
{
    //crickets
}
