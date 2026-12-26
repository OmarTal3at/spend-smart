<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

$month = isset($_GET['month']) && isValidMonth($_GET['month']) ? $_GET['month'] : currentMonth(); // Reads valid month or defaults to current month

$stmt = $pdo->prepare("SELECT amount, type, category FROM transactions WHERE user_id = ? AND DATE_FORMAT(date, '%Y-%m') = ?"); // Prepares monthly budget query
$stmt->execute([(int) $currentUser['id'], $month]); // Runs query only for this user and month
$rows = $stmt->fetchAll(); // Loads all matching entries

$income = 0; // Starts monthly income total at zero
$spent = ['needs' => 0, 'wants' => 0, 'savings' => 0]; // Starts spending counters per budget group

foreach ($rows as $row) { // Loops through transactions to fill income and group totals
  if ($row['type'] === 'income') { // Sums income entries as the budget base
    $income += (float) $row['amount']; // Adds income amount
  } elseif (isset($CATS[$row['category']])) { // Maps expense category to a budget group
    $group = $CATS[$row['category']]; // Looks up needs, wants, or savings
    if (isset($spent[$group])) { // Ignores unexpected categories safely
      $spent[$group] += (float) $row['amount']; // Adds expense to its budget group
    } // Ends group check
  } // Ends income/expense check
} // Ends totals loop

$rule = [ // Loads this user's saved 50/30/20 percentages
  'needs' => (int) $currentUser['needs'], // User's Needs percentage
  'wants' => (int) $currentUser['wants'], // User's Wants percentage
  'savings' => (int) $currentUser['savings'], // User's Savings percentage
]; // Ends rule array

$groupInfo = $GROUP_INFO; // Uses budget group names and subtitles loaded from categories.xml

$pageTitle = '50/30/20 Budget'; // Browser tab title for this page
$activePage = 'budget.php'; // Highlights 50/30/20 in the navbar
require 'header.php'; // Outputs HTML head and navigation bar
/* Ends Budget PHP logic */ ?>

  <main> <!-- Holds the unique main content of this page -->
    <h1>50 / 30 / 20 Budget</h1> <!-- Main page heading -->
    <p class="page-desc">Budgets are calculated from your monthly income.</p> <!-- Short explanation under the title -->

    <label for="month">Month</label> <!-- Label connected to the month picker -->
    <form method="get" action="budget.php" class="month-form"> <!-- Reloads budget totals for the chosen month -->
      <input type="month" id="month" name="month" class="auto-submit" value="<?php echo e($month); ?>" placeholder="YYYY-MM" pattern="[0-9]{4}-[0-9]{2}" title="Enter month as YYYY-MM (e.g. 2026-12)"> <!-- Month picker with text fallback -->
      <button type="submit" class="grey">Show</button> <!-- Submit button for browsers without auto-submit -->
    </form> <!-- Ends the month selector form -->

    <div id="warn" class="msg<?php echo $income <= 0 ? ' err' : ''; ?>" role="alert"><?php echo $income <= 0 ? 'No income recorded this month. Add an income entry to see your budget limits.' : ''; ?></div> <!-- Warning box when no income is logged -->

    <section id="groups" aria-label="Budget categories"> <!-- Container holding Needs, Wants, and Savings cards -->
<?php foreach ($groupInfo as $key => $info): /* Renders one card per budget group */ ?>
<?php // Calculates limit, percentage, bar color, and note for this group
  $limit = $income * $rule[$key] / 100; // Allowed money for this group
  $raw = $limit > 0 ? ($spent[$key] / $limit) * 100 : 0; // Uncapped usage percentage
  $pct = min($raw, 100); // Caps progress bar width at 100%
  if ($key === 'savings') { // Savings bar rewards reaching 100%
    $barClass = $raw >= 100 ? 'ok' : 'savings'; // Green when goal reached, emerald otherwise
    $note = $raw >= 100 ? 'Goal reached — well done!' : money(max($limit - $spent[$key], 0)) . ' remaining to hit your goal'; // Sets savings note
  } else { // Needs and Wants warn when nearing or exceeding limit
    if ($raw > 100) { // Spent more than allowed limit
      $barClass = 'over'; // Red bar for over budget
    } elseif ($raw >= 80) { // Spent 80% or more of limit
      $barClass = 'warn'; // Orange warning bar
    } else { // Still within healthy limit
      $barClass = 'ok'; // Green healthy bar
    } // Ends bar color check
    $note = $spent[$key] > $limit ? 'Over budget by ' . money($spent[$key] - $limit) : money($limit - $spent[$key]) . ' remaining'; // Sets spending note
  } // Ends savings vs spending check
/* Ends group math */ ?>
      <article class="budget-card"> <!-- Card for one 50/30/20 group -->
        <div class="budget-meta"> <!-- Top row with name and percentage rule -->
          <div> <!-- Left side with group name and examples -->
            <b><?php echo e($info['name']); ?></b> <!-- Budget group name -->
            <small class="budget-sub"><?php echo e($info['sub']); ?></small> <!-- Example categories subtitle -->
          </div> <!-- Ends left side -->
          <span><?php echo (int) $rule[$key]; ?>% of income</span> <!-- Target percentage label -->
        </div> <!-- Ends top metadata row -->
        <div class="bar"><div class="bar-fill <?php echo $barClass; ?>" data-pct="<?php echo round($pct, 1); ?>"></div></div> <!-- Progress bar filled by app.js -->
        <div class="budget-footer"> <!-- Bottom row with status note and totals -->
          <span class="budget-note"><?php echo e($note); ?></span> <!-- Remaining or over-budget message -->
          <span class="budget-pct"><?php echo e(money($spent[$key])); ?> / <?php echo e(money($limit)); ?></span> <!-- Spent vs limit totals -->
        </div> <!-- Ends bottom footer row -->
      </article> <!-- Ends budget group card -->
<?php endforeach; /* Ends budget groups loop */ ?>
    </section> <!-- Ends budget categories container -->
  </main> <!-- Ends the main content area -->

<?php require 'footer.php'; /* Loads shared footer, script, and closing tags */ ?>
