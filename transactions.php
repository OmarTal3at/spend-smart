<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) { // Handles deleting one transaction
  $deleteId = (int) $_POST['delete_id']; // Converts posted ID safely to an integer
  $stmt = $pdo->prepare('DELETE FROM transactions WHERE id = ? AND user_id = ?'); // Ensures user only deletes own row
  $stmt->execute([$deleteId, (int) $currentUser['id']]); // Executes the delete query
  $qs = http_build_query([ // Keeps current search and filter after redirect
    'search' => trim($_POST['search'] ?? ''), // Preserves search keyword
    'filter' => trim($_POST['filter'] ?? 'all'), // Preserves selected type filter
  ]); // Ends query string builder
  header('Location: transactions.php?' . $qs); // Redirects back to prevent duplicate delete on refresh
  exit; // Stops script after redirect
} // Ends delete handler

$search = trim($_GET['search'] ?? ''); // Reads search text from query string
$filter = $_GET['filter'] ?? 'all'; // Reads type filter from query string
if (!in_array($filter, ['all', 'income', 'expense'], true)) { // Restricts filter to allowed values
  $filter = 'all'; // Falls back to showing all types
} // Ends filter validation

$sql = 'SELECT id, text, amount, type, category, date FROM transactions WHERE user_id = ?'; // Base query for user's rows
$params = [(int) $currentUser['id']]; // Starts bound parameter list with user ID

if ($filter !== 'all') { // Adds type filter when user picks Income or Expenses only
  $sql .= ' AND type = ?'; // Filters by selected transaction type
  $params[] = $filter; // Binds filter value safely
} // Ends type filter check

if ($search !== '') { // Adds text search when user types a keyword
  $sql .= ' AND text LIKE ?'; // Searches description case-insensitively in MySQL
  $params[] = '%' . $search . '%'; // Wraps keyword with wildcards for partial match
} // Ends search filter check

$sql .= ' ORDER BY date DESC, id DESC'; // Shows newest transactions first
$stmt = $pdo->prepare($sql); // Prepares the dynamic query safely
$stmt->execute($params); // Executes query with bound parameters
$transactions = $stmt->fetchAll(); // Loads all matching transactions

$pageTitle = 'Transactions'; // Browser tab title for this page
$activePage = 'transactions.php'; // Highlights Transactions in the navbar
require 'header.php'; // Outputs HTML head and navigation bar
/* Ends Transactions PHP logic */ ?>

  <main> <!-- Holds the unique main content of this page -->
    <h1>All Transactions</h1> <!-- Main page heading -->
    <section class="card" aria-label="Transaction history"> <!-- Card holding search, filter, and list -->
      <form method="get" action="transactions.php" class="row filter-row"> <!-- Submits search and filter to PHP -->
        <div> <!-- First column holding the search input -->
          <label for="search">Search</label> <!-- Label connected to the search box -->
          <input id="search" name="search" type="search" value="<?php echo e($search); ?>" placeholder="Search transactions…"> <!-- Filters transactions by text -->
        </div> <!-- Ends the search column -->
        <div> <!-- Second column holding the type dropdown -->
          <label for="filter">Filter by type</label> <!-- Label connected to the filter select menu -->
          <select id="filter" name="filter" class="auto-submit"> <!-- Dropdown to filter all, income, or expenses -->
            <option value="all"<?php echo $filter === 'all' ? ' selected' : ''; ?>>All types</option> <!-- Shows both income and expenses -->
            <option value="income"<?php echo $filter === 'income' ? ' selected' : ''; ?>>Income only</option> <!-- Shows only income transactions -->
            <option value="expense"<?php echo $filter === 'expense' ? ' selected' : ''; ?>>Expenses only</option> <!-- Shows only expense transactions -->
          </select> <!-- Ends the filter dropdown -->
        </div> <!-- Ends the filter column -->
        <div class="filter-actions"> <!-- Compact column holding the Filter button -->
          <button type="submit" class="grey">Filter</button> <!-- Applies search and filter values -->
        </div> <!-- Ends the button column -->
      </form> <!-- Ends the filter form -->

      <ul id="list"> <!-- Unordered list showing matching transactions -->
<?php if (empty($transactions)): /* Shows empty state when nothing matches */ ?>
        <li class="empty">Nothing found.</li> <!-- Friendly empty search result -->
<?php else: /* Loops through each matching transaction */ ?>
<?php foreach ($transactions as $t): /* Renders one transaction row with Delete button */ ?>
        <li class="tx"> <!-- Single transaction item row -->
          <div> <!-- Left side with description, category, and date -->
            <b><?php echo e($t['text']); ?></b> <!-- Transaction description -->
            <small><span class="tx-cat"><?php echo e($t['category']); ?></span><?php echo e($t['date']); ?></small> <!-- Category pill and date -->
          </div> <!-- Ends left side -->
          <div class="tx-right"> <!-- Right side with amount and delete form -->
            <b class="tx-amount <?php echo e($t['type']); ?>"><?php echo ($t['type'] === 'income' ? '+' : '−') . e(money($t['amount'])); ?></b> <!-- Signed amount in EGP -->
            <form method="post" action="transactions.php" class="inline-form"> <!-- Deletes this single row safely -->
              <input type="hidden" name="delete_id" value="<?php echo (int) $t['id']; ?>"> <!-- ID of the row to delete -->
              <input type="hidden" name="search" value="<?php echo e($search); ?>"> <!-- Keeps current search after delete -->
              <input type="hidden" name="filter" value="<?php echo e($filter); ?>"> <!-- Keeps current filter after delete -->
              <button type="submit" class="danger confirm-btn" data-confirm="Delete this transaction?">Delete</button> <!-- Delete button with confirm popup -->
            </form> <!-- Ends inline delete form -->
          </div> <!-- Ends right side -->
        </li> <!-- Ends transaction row -->
<?php endforeach; /* Ends transactions loop */ ?>
<?php endif; /* Ends empty check */ ?>
      </ul> <!-- Ends transactions list -->
      <hr class="divider"> <!-- Thin line separating the list from action buttons -->
      <div class="btn-group"> <!-- Container spacing action links evenly -->
        <a class="btn" href="add.php">+ Add transaction</a> <!-- Opens the Add Transaction page -->
        <a class="btn grey" href="export.php?download=1">Export XML</a> <!-- Downloads user transactions as an XML file -->
        <a class="btn grey" href="export.php" target="_blank" rel="noopener">View XML</a> <!-- Opens formatted XML export in a new tab -->
      </div> <!-- Ends action button group -->
    </section> <!-- Ends the transaction list card -->
  </main> <!-- Ends the main content area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
