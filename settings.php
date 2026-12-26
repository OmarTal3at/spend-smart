<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

$msgText = ''; // Holds feedback message text
$msgType = ''; // Holds css class err or ok

$needsVal = (string) $currentUser['needs']; // Current Needs % shown in the form
$wantsVal = (string) $currentUser['wants']; // Current Wants % shown in the form
$savingsVal = (string) $currentUser['savings']; // Current Savings % shown in the form

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Handles settings form actions
  $action = $_POST['action'] ?? ''; // Reads which action button was submitted

  if ($action === 'save_rule') { // Updates custom 50/30/20 percentages
    $needsVal = trim($_POST['needs'] ?? ''); // Reads Needs % input
    $wantsVal = trim($_POST['wants'] ?? ''); // Reads Wants % input
    $savingsVal = trim($_POST['savings'] ?? ''); // Reads Savings % input

    $rawList = [$needsVal, $wantsVal, $savingsVal]; // Groups inputs for easy validation
    $validRange = true; // Tracks if every value is an integer between 0 and 100
    foreach ($rawList as $raw) { // Checks each percentage value
      if ($raw === '' || !is_numeric($raw) || (float) $raw < 0 || (float) $raw > 100) { // Rejects blanks or out-of-range numbers
        $validRange = false; // Marks validation as failed
      } // Ends range check
    } // Ends validation loop

    if (!$validRange) { // Shows range error message
      $msgType = 'err'; // Styles message red
      $msgText = 'Each percentage must be between 0 and 100.'; // Explains valid range
    } elseif ((int) $needsVal + (int) $wantsVal + (int) $savingsVal !== 100) { // Checks sum equals 100
      $msgType = 'err'; // Styles message red
      $msgText = 'The three values must add up to exactly 100.'; // Explains sum requirement
    } else { // Saves new percentages to the users table
      $stmt = $pdo->prepare('UPDATE users SET needs = ?, wants = ?, savings = ? WHERE id = ?'); // Prepares update query
      $stmt->execute([(int) $needsVal, (int) $wantsVal, (int) $savingsVal, (int) $currentUser['id']]); // Updates only this user
      $currentUser['needs'] = (int) $needsVal; // Updates local user array
      $currentUser['wants'] = (int) $wantsVal; // Updates local user array
      $currentUser['savings'] = (int) $savingsVal; // Updates local user array
      $msgType = 'ok'; // Styles message green
      $msgText = 'Saved to your account.'; // Confirms save succeeded
    } // Ends rule validation branch
  } elseif ($action === 'load_sample') { // Inserts 7 demo transactions for the current month
    $mo = currentMonth() . '-05'; // Uses the 5th day of the current month
    $sampleRows = [ // Sample income and expense entries
      ['Salary', 8000, 'income', 'Salary'], // Sample salary income
      ['Rent', 2500, 'expense', 'Rent'], // Sample rent expense
      ['Groceries', 900, 'expense', 'Food'], // Sample food expense
      ['Taxi', 300, 'expense', 'Transport'], // Sample transport expense
      ['Cinema', 250, 'expense', 'Fun'], // Sample entertainment expense
      ['Shoes', 700, 'expense', 'Shopping'], // Sample shopping expense
      ['Saved', 1000, 'expense', 'Savings'], // Sample savings contribution
    ]; // Ends sample rows array

    $pdo->beginTransaction(); // Inserts all 7 sample rows together safely
    $stmt = $pdo->prepare('INSERT INTO transactions (user_id, text, amount, type, category, date) VALUES (?, ?, ?, ?, ?, ?)'); // Prepares insert query
    foreach ($sampleRows as $s) { // Loops through each sample transaction
      $stmt->execute([(int) $currentUser['id'], $s[0], $s[1], $s[2], $s[3], $mo]); // Saves one sample row
    } // Ends sample insert loop
    $pdo->commit(); // Commits all sample rows at once
    header('Location: index.php'); // Redirects to Dashboard to view sample data
    exit; // Stops script after redirect
  } elseif ($action === 'clear_all') { // Deletes all transactions for this user
    $stmt = $pdo->prepare('DELETE FROM transactions WHERE user_id = ?'); // Prepares delete-all query
    $stmt->execute([(int) $currentUser['id']]); // Removes only this user's transactions
    header('Location: index.php'); // Redirects to Dashboard
    exit; // Stops script after redirect
  } // Ends action switch
} // Ends POST handler

$pageTitle = 'Settings'; // Browser tab title for this page
$activePage = 'settings.php'; // Highlights Settings in the navbar
require 'header.php'; // Outputs HTML head and navigation bar
/* Ends Settings PHP logic */ ?>

  <main> <!-- Holds the unique main content of this page -->
    <h1>Settings</h1> <!-- Main page heading -->

    <section class="card"> <!-- Card for editing custom 50/30/20 percentages -->
      <h2 class="card-title">Budget rule</h2> <!-- Section heading using valid h2 level -->
      <p class="card-desc">The three percentages must add up to 100.</p> <!-- Short helper instruction -->
      <form id="ruleForm" method="post" action="settings.php" novalidate> <!-- Submits updated percentages to PHP -->
        <input type="hidden" name="action" value="save_rule"> <!-- Tells PHP to update budget percentages -->
        <div class="row"> <!-- Three-column row for percentage inputs -->
          <div> <!-- First column for Needs percentage -->
            <label for="needs">Needs %</label> <!-- Label connected to the Needs input -->
            <input id="needs" name="needs" type="number" min="0" max="100" value="<?php echo e($needsVal); ?>" required> <!-- Number input from 0 to 100 -->
          </div> <!-- Ends the Needs column -->
          <div> <!-- Second column for Wants percentage -->
            <label for="wants">Wants %</label> <!-- Label connected to the Wants input -->
            <input id="wants" name="wants" type="number" min="0" max="100" value="<?php echo e($wantsVal); ?>" required> <!-- Number input from 0 to 100 -->
          </div> <!-- Ends the Wants column -->
          <div> <!-- Third column for Savings percentage -->
            <label for="savings">Savings %</label> <!-- Label connected to the Savings input -->
            <input id="savings" name="savings" type="number" min="0" max="100" value="<?php echo e($savingsVal); ?>" required> <!-- Number input from 0 to 100 -->
          </div> <!-- Ends the Savings column -->
        </div> <!-- Ends the percentages row -->
        <button type="submit" id="saveRule">Save percentages</button> <!-- Submit button saving the updated rule -->
        <div class="msg<?php echo $msgType !== '' ? ' ' . $msgType : ''; ?>" id="msg" role="alert"><?php echo e($msgText); ?></div> <!-- Feedback box shown after saving or error -->
      </form> <!-- Ends the budget rule form -->
    </section> <!-- Ends the budget rule card -->

    <section class="card"> <!-- Card for sample data and clearing all data -->
      <h2 class="card-title">Data</h2> <!-- Section heading using valid h2 level -->
      <p class="card-desc">Load sample data to explore the app, or wipe everything to start fresh.</p> <!-- Short helper instruction -->
      <div class="btn-group"> <!-- Container spacing the data action buttons evenly -->
        <form method="post" action="settings.php" class="inline-form"> <!-- Form to insert 7 demo transactions -->
          <input type="hidden" name="action" value="load_sample"> <!-- Tells PHP to load sample data -->
          <button type="submit" class="grey" id="sample">Load sample data</button> <!-- Inserts 7 demo transactions -->
        </form> <!-- Ends sample data form -->
        <form method="post" action="settings.php" class="inline-form"> <!-- Form to delete all user transactions -->
          <input type="hidden" name="action" value="clear_all"> <!-- Tells PHP to wipe user's transactions -->
          <button type="submit" class="danger confirm-btn" id="clear" data-confirm="Delete ALL your transactions? This cannot be undone.">Delete all data</button> <!-- Deletes every transaction with confirmation -->
        </form> <!-- Ends delete-all form -->
        <a class="btn grey" href="export.php?download=1">Export XML</a> <!-- Downloads user transactions as an XML file -->
        <a class="btn grey" href="export.php" target="_blank" rel="noopener">View XML</a> <!-- Opens formatted XML export in a new tab -->
      </div> <!-- Ends the button group -->
    </section> <!-- Ends the data card -->
  </main> <!-- Ends the main content area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
