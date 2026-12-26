<?php // Starts PHP database connection and shared helper functions
if (session_status() === PHP_SESSION_NONE) { // Checks if a PHP session is already open
  session_start(); // Starts the session to remember the logged-in user
} // Ends session start check

$dbHost = '127.0.0.1'; // Default MySQL host address in XAMPP
$dbName = 'spend_smart'; // Database name created by database.sql
$dbUser = 'root'; // Default MySQL username in XAMPP
$dbPass = ''; // Default MySQL password in XAMPP (empty by default)

try { // Tries to connect to MySQL using PDO
  $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4"; // Builds the PDO connection string
  $pdo = new PDO($dsn, $dbUser, $dbPass, [ // Opens the database connection with safe options
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // Throws clear exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // Returns rows as named arrays
    PDO::ATTR_EMULATE_PREPARES => false, // Uses real prepared statements for safety
  ]); // Ends PDO connection options array
} catch (PDOException $ex) { // Runs if MySQL is stopped or database.sql is not imported
  http_response_code(500); // Sends a server error HTTP status code
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'; // Starts friendly error HTML page
  echo '<meta name="viewport" content="width=device-width, initial-scale=1">'; // Keeps error page mobile-friendly
  echo '<title>Database Error | Spend Smart</title><link rel="stylesheet" href="style.css"></head>'; // Reuses site CSS
  echo '<body><main class="auth-wrap"><section class="auth-card">'; // Centers the error message card
  echo '<h1 class="auth-brand"><span>Spend Smart</span></h1>'; // Displays app brand heading
  echo '<p class="auth-sub">Could not connect to the MySQL database.</p>'; // Explains what failed
  echo '<div class="msg err">Start MySQL in XAMPP and import database.sql in phpMyAdmin.</div>'; // Gives fix steps
  echo '</section></main></body></html>'; // Closes the friendly error page
  exit; // Stops loading the rest of the page
} // Ends try-catch connection block

$CATS = []; // Maps every transaction category to its 50/30/20 budget group
$GROUP_INFO = []; // Holds display names and subtitles for budget groups
$xmlPath = __DIR__ . '/categories.xml'; // Path to the XML categories configuration file

if (function_exists('simplexml_load_file') && is_readable($xmlPath)) { // Checks XML file can be read
  $xml = simplexml_load_file($xmlPath); // Loads categories.xml using PHP SimpleXML
  if ($xml !== false && isset($xml->groups->group)) { // Confirms XML structure is valid
    foreach ($xml->groups->group as $group) { // Loops through each XML group node
      $groupId = (string) $group['id']; // Reads group ID such as needs or wants
      if ($groupId !== 'income') { // Stores display info for budget card groups only
        $GROUP_INFO[$groupId] = [ // Saves group title and subtitle from XML
          'name' => (string) $group['name'], // Reads group display name attribute
          'sub' => (string) $group->subtitle, // Reads group subtitle text
        ]; // Ends group info entry
      } // Ends non-income group check
      foreach ($group->category as $cat) { // Loops through each category inside the group
        $CATS[(string) $cat] = $groupId; // Maps category name to its parent group ID
      } // Ends category node loop
    } // Ends group node loop
  } // Ends valid XML check
} // Ends XML load check

if (empty($CATS)) { // Safe fallback array if categories.xml is ever missing
  $CATS = [ // Default category-to-group mapping
    'Salary' => 'income', // Regular job income category
    'Freelance' => 'income', // Freelance work income category
    'Rent' => 'needs', // Housing rent expense category
    'Food' => 'needs', // Groceries and food expense category
    'Transport' => 'needs', // Bus, taxi, or fuel expense category
    'Bills' => 'needs', // Electricity, water, or internet bills
    'Shopping' => 'wants', // Clothes and non-essential shopping
    'Fun' => 'wants', // Entertainment and outings
    'Subscriptions' => 'wants', // Streaming and monthly apps
    'Savings' => 'savings', // Money set aside for savings goals
  ]; // Ends fallback category array
} // Ends fallback categories check

if (empty($GROUP_INFO)) { // Safe fallback labels if categories.xml is missing
  $GROUP_INFO = [ // Default budget card names and example subtitles
    'needs' => ['name' => 'Needs', 'sub' => 'Rent · Food · Bills · Transport'], // Needs card info
    'wants' => ['name' => 'Wants', 'sub' => 'Shopping · Fun · Subscriptions'], // Wants card info
    'savings' => ['name' => 'Savings', 'sub' => 'Savings contributions'], // Savings card info
  ]; // Ends fallback group info array
} // Ends fallback group info check

function e($value) { // Safely escapes text before printing it into HTML
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); // Blocks XSS script injection
} // Ends e() helper

function money($amount) { // Formats a number as Egyptian Pounds (EGP)
  return number_format((float) $amount, 0, '.', ',') . ' EGP'; // Adds commas and EGP label
} // Ends money() helper

function currentMonth() { // Returns the current year and month (YYYY-MM)
  return date('Y-m'); // Uses PHP server date for default month picker
} // Ends currentMonth() helper

function todayDate() { // Returns today's calendar date (YYYY-MM-DD)
  return date('Y-m-d'); // Uses PHP server date for default date picker
} // Ends todayDate() helper

function isValidMonth($month) { // Checks that a month string matches YYYY-MM
  return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $month) === 1; // Validates year and 01-12 month
} // Ends isValidMonth() helper

function isValidDate($date) { // Checks that a date string is a real YYYY-MM-DD date
  if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $date, $parts) !== 1) { // Checks format first
    return false; // Rejects badly formatted date strings
  } // Ends format check
  return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]); // Confirms real calendar day
} // Ends isValidDate() helper

function getCurrentUser(PDO $pdo) { // Loads the signed-in user's row from MySQL
  if (empty($_SESSION['user_id'])) { // Checks if a user ID is saved in the session
    return null; // Returns null when nobody is signed in
  } // Ends empty session check
  $stmt = $pdo->prepare('SELECT id, username, email, needs, wants, savings FROM users WHERE id = ? LIMIT 1'); // Prepares user query
  $stmt->execute([(int) $_SESSION['user_id']]); // Runs query with the session user ID
  $user = $stmt->fetch(); // Fetches the user row if it still exists
  if (!$user) { // Clears stale session if the account was deleted from MySQL
    $_SESSION = []; // Empties session values
    return null; // Treats visitor as logged out
  } // Ends deleted-user check
  return $user; // Returns the logged-in user details
} // Ends getCurrentUser() helper

function requireAuth(PDO $pdo) { // Protects private pages from logged-out visitors
  $user = getCurrentUser($pdo); // Checks who is currently signed in
  if (!$user) { // Runs if no valid session user exists
    header('Location: login.php'); // Redirects the browser to the login page
    exit; // Stops executing the protected page
  } // Ends unauthenticated check
  return $user; // Returns the verified user array
} // Ends requireAuth() helper

function redirectIfLoggedIn(PDO $pdo) { // Sends signed-in users straight to Dashboard
  if (getCurrentUser($pdo) !== null) { // Checks if the visitor already has an active login
    header('Location: index.php'); // Redirects signed-in users to the Dashboard
    exit; // Stops loading login or sign-up page
  } // Ends active session check
} // Ends redirectIfLoggedIn() helper
/* Ends db.php setup */ ?>
