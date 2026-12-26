<?php // Starts PHP logout script
if (session_status() === PHP_SESSION_NONE) { // Checks if a session is already started
  session_start(); // Opens the current session so it can be cleared
} // Ends session start check

$_SESSION = []; // Removes all session data such as user_id and username

if (ini_get('session.use_cookies')) { // Checks whether PHP stores sessions using cookies
  $params = session_get_cookie_params(); // Reads the current session cookie settings
  setcookie( // Deletes the session cookie from the browser
    session_name(), // Uses the active session cookie name
    '', // Sets cookie value to empty
    time() - 42000, // Sets expiration in the past so the browser deletes it
    $params['path'], // Matches original cookie path
    $params['domain'], // Matches original cookie domain
    $params['secure'], // Matches original secure flag
    $params['httponly'] // Matches original HTTP-only flag
  ); // Ends cookie deletion call
} // Ends cookie check

session_destroy(); // Destroys the session file on the server
header('Location: login.php'); // Redirects the user back to the sign-in page
exit; // Stops script execution immediately
/* Ends logout.php */ ?>
