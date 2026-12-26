<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

$text = ''; // Holds the description input value
$amount = ''; // Holds the amount input value
$type = 'expense'; // Defaults transaction type to expense
$category = 'Rent'; // Defaults category to the first expense category
$date = todayDate(); // Defaults transaction date to today
$error = ''; // Holds any validation error message

if ($_SERVER['REQUEST_METHOD'] === 'POST') { // Handles form submission to save a transaction
  $text = trim($_POST['text'] ?? ''); // Reads and trims the description
  $amountRaw = trim($_POST['amount'] ?? ''); // Reads raw amount text
  $amountVal = (float) $amountRaw; // Converts amount text to a number
  $type = ($_POST['type'] ?? 'expense') === 'income' ? 'income' : 'expense'; // Accepts only income or expense
  $category = trim($_POST['category'] ?? ''); // Reads selected category
  $date = trim($_POST['date'] ?? ''); // Reads selected date
  $amount = $amountRaw; // Keeps typed amount in case of error

  $isValidCategory = isset($CATS[$category]) && (($CATS[$category] === 'income') === ($type === 'income')); // Confirms category matches type

  if ($text === '' || $amountRaw === '' || $amountVal <= 0 || !isValidDate($date)) { // Validates required fields
    $error = 'Please fill every field and enter an amount above 0.'; // Sets clear error message
  } elseif (!$isValidCategory) { // Checks category belongs to selected type
    $error = 'Please choose a valid category for the selected type.'; // Sets category mismatch error
  } else { // All inputs are valid, insert into MySQL
    $stmt = $pdo->prepare('INSERT INTO transactions (user_id, text, amount, type, category, date) VALUES (?, ?, ?, ?, ?, ?)'); // Prepares insert statement
    $stmt->execute([(int) $currentUser['id'], $text, $amountVal, $type, $category, $date]); // Saves transaction for this user
    header('Location: transactions.php'); // Redirects to the full transactions list
    exit; // Stops executing after redirect
  } // Ends validation branch
} // Ends POST handler

$matchingCats = []; // Collects categories matching the current type
foreach ($CATS as $catName => $group) { // Loops through all category mappings
  if (($group === 'income') === ($type === 'income')) { // Keeps income or expense categories only
    $matchingCats[] = $catName; // Adds matching category name
  } // Ends type match check
} // Ends category filter loop

$pageTitle = 'Add Transaction'; // Browser tab title for this page
$activePage = 'add.php'; // Highlights Add in the navbar
require 'header.php'; // Outputs HTML head and navigation bar
/* Ends Add Transaction PHP logic */ ?>

  <main> <!-- Holds the unique main content of this page -->
    <h1>Add a transaction</h1> <!-- Main page heading -->
    <section class="card"> <!-- Card containing the add transaction form -->
      <form id="addForm" method="post" action="add.php" novalidate> <!-- Submits new transaction to PHP -->
        <label for="text">Description</label> <!-- Label connected to the description input -->
        <input id="text" name="text" type="text" value="<?php echo e($text); ?>" placeholder="e.g. Lunch, Monthly rent, Freelance payment" required> <!-- Text input for what the transaction was for -->

        <div class="row"> <!-- Two-column row for amount and type -->
          <div> <!-- First column holding the amount field -->
            <label for="amount">Amount (EGP)</label> <!-- Label connected to the amount input -->
            <input id="amount" name="amount" type="number" min="1" step="0.01" value="<?php echo e($amount); ?>" placeholder="0" required> <!-- Number input for the amount in EGP -->
          </div> <!-- Ends the amount column -->
          <div> <!-- Second column holding the type dropdown -->
            <label for="type">Type</label> <!-- Label connected to the type select menu -->
            <select id="type" name="type"> <!-- Dropdown to pick Expense or Income -->
              <option value="expense"<?php echo $type === 'expense' ? ' selected' : ''; ?>>Expense</option> <!-- Option for money spent -->
              <option value="income"<?php echo $type === 'income' ? ' selected' : ''; ?>>Income</option> <!-- Option for money received -->
            </select> <!-- Ends the type dropdown -->
          </div> <!-- Ends the type column -->
        </div> <!-- Ends the first form row -->

        <div class="row"> <!-- Two-column row for category and date -->
          <div> <!-- First column holding the category dropdown -->
            <label for="category">Category</label> <!-- Label connected to the category select menu -->
            <select id="category" name="category" data-selected="<?php echo e($category); ?>" data-cats="<?php echo e(json_encode($CATS)); ?>"> <!-- Dropdown synced with categories.xml and Type -->
<?php foreach ($matchingCats as $catName): /* Outputs valid categories on initial load */ ?>
              <option value="<?php echo e($catName); ?>"<?php echo $category === $catName ? ' selected' : ''; ?>><?php echo e($catName); ?></option> <!-- One category option -->
<?php endforeach; /* Ends category options loop */ ?>
            </select> <!-- Ends the category dropdown -->
          </div> <!-- Ends the category column -->
          <div> <!-- Second column holding the date picker -->
            <label for="date">Date</label> <!-- Label connected to the date input -->
            <input id="date" name="date" type="date" value="<?php echo e($date); ?>" required> <!-- Date input defaulting to today -->
          </div> <!-- Ends the date column -->
        </div> <!-- Ends the second form row -->

        <button type="submit" id="save">Save transaction</button> <!-- Submit button that saves the new entry -->
        <div class="msg<?php echo $error !== '' ? ' err' : ''; ?>" id="msg" role="alert"><?php echo e($error); ?></div> <!-- Feedback box shown on validation error -->
      </form> <!-- Ends the add transaction form -->
    </section> <!-- Ends the form card -->
  </main> <!-- Ends the main content area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
