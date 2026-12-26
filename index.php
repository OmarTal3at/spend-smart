<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

$month = isset($_GET['month']) && isValidMonth($_GET['month']) ? $_GET['month'] : currentMonth(); // Reads valid month or defaults to current month

$stmt = $pdo->prepare("SELECT id, text, amount, type, category, date FROM transactions WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ? ORDER BY date DESC, id DESC"); // Prepares monthly transactions query
$stmt->execute([(int) $currentUser['id'], $month]); // Runs query only for this user and month
$rows = $stmt->fetchAll(); // Loads all matching transactions into an array

$income = 0; // Starts total monthly income counter at zero
$expenses = 0; // Starts total monthly expenses counter at zero
foreach ($rows as $row) { // Loops through each transaction to sum totals
  if ($row['type'] === 'income') { // Checks whether entry is income
    $income += (float) $row['amount']; // Adds amount to total income
  } else { // Otherwise entry is an expense
    $expenses += (float) $row['amount']; // Adds amount to total expenses
  } // Ends income/expense check
} // Ends totals loop

$balance = $income - $expenses; // Calculates remaining balance for the month
$balanceClass = $balance >= 0 ? 'income' : 'expense'; // Picks green for positive or red for negative
$recent = array_slice($rows, 0, 5); // Keeps only the 5 newest transactions for the Dashboard

$pageTitle = 'Dashboard'; // Browser tab title for this page
$activePage = 'index.php'; // Highlights Dashboard in the navbar
require 'header.php'; // Outputs HTML head and navigation bar
/* Ends Dashboard PHP logic */ ?>

  <main> <!-- Holds the unique main content of this page -->
    <h1>Dashboard</h1> <!-- Main page heading -->

    <label for="month">Month</label> <!-- Label connected to the month picker -->
    <form method="get" action="index.php" class="month-form"> <!-- Reloads Dashboard for the chosen month -->
      <input type="month" id="month" name="month" class="auto-submit" value="<?php echo e($month); ?>" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" title="Enter month as YYYY-MM (e.g. 2026-12)"> <!-- Month picker with text fallback -->
      <button type="submit" class="grey">Show</button> <!-- Submit button for browsers without auto-submit -->
    </form> <!-- Ends the month selector form -->

    <section class="cards" aria-label="Monthly summary"> <!-- Grid holding the three summary stat cards -->
      <article class="card"> <!-- Card showing total monthly income -->
        <small>Income</small> <!-- Small label for the income card -->
        <h2 class="income" id="inc"><?php echo e(money($income)); ?></h2> <!-- Displays total monthly income -->
      </article> <!-- Ends the income card -->
      <article class="card"> <!-- Card showing total monthly expenses -->
        <small>Expenses</small> <!-- Small label for the expenses card -->
        <h2 class="expense" id="exp"><?php echo e(money($expenses)); ?></h2> <!-- Displays total monthly expenses -->
      </article> <!-- Ends the expenses card -->
      <article class="card"> <!-- Card showing remaining monthly balance -->
        <small>Balance</small> <!-- Small label for the balance card -->
        <h2 class="<?php echo $balanceClass; ?>" id="bal"><?php echo e(money($balance)); ?></h2> <!-- Displays income minus expenses -->
      </article> <!-- Ends the balance card -->
    </section> <!-- Ends the summary cards grid -->

    <section class="card"> <!-- Card listing the latest transactions -->
      <h2 class="card-title">Recent transactions</h2> <!-- Section heading matching card style -->
      <ul id="list"> <!-- Unordered list showing recent items -->
<?php if (empty($recent)): /* Shows empty state when no entries exist this month */ ?>
        <li class="empty">No transactions this month yet.</li> <!-- Friendly empty list item -->
<?php else: /* Loops through up to 5 recent transactions */ ?>
<?php foreach ($recent as $t): /* Renders one recent transaction row */ ?>
        <li class="tx"> <!-- Single transaction item row -->
          <div> <!-- Left side with description, category, and date -->
            <b><?php echo e($t['text']); ?></b> <!-- Transaction description -->
            <small><span class="tx-cat"><?php echo e($t['category']); ?></span><?php echo e($t['date']); ?></small> <!-- Category pill and date -->
          </div> <!-- Ends left side -->
          <div class="tx-right"> <!-- Right side with formatted amount -->
            <b class="tx-amount <?php echo e($t['type']); ?>"><?php echo ($t['type'] === 'income' ? '+' : '−') . e(money($t['amount'])); ?></b> <!-- Signed amount in EGP -->
          </div> <!-- Ends right side -->
        </li> <!-- Ends transaction row -->
<?php endforeach; /* Ends recent transactions loop */ ?>
<?php endif; /* Ends empty check */ ?>
      </ul> <!-- Ends recent transactions list -->
      <hr class="divider"> <!-- Thin line separating the list from buttons -->
      <div class="btn-group"> <!-- Container spacing the action buttons evenly -->
        <a class="btn" href="add.php">+ Add transaction</a> <!-- Primary button link to Add page -->
        <a class="btn grey" href="transactions.php">See all</a> <!-- Secondary button link to Transactions page -->
      </div> <!-- Ends the button group -->
    </section> <!-- Ends the recent transactions card -->
  </main> <!-- Ends the main content area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
