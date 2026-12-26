<?php // Loads database connection and verifies the signed-in user
require_once 'db.php'; // Connects to MySQL and loads helper functions
$currentUser = requireAuth($pdo); // Redirects to login.php if not signed in

$stmt = $pdo->prepare('SELECT id, text, amount, type, category, date FROM transactions WHERE user_id = ? ORDER BY date DESC, id DESC'); // Prepares export query
$stmt->execute([(int) $currentUser['id']]); // Fetches only this user's transactions
$rows = $stmt->fetchAll(); // Loads all user transactions into an array

$dom = new DOMDocument('1.0', 'UTF-8'); // Creates a new UTF-8 XML document
$dom->formatOutput = true; // Formats the XML output with clean indentation

$root = $dom->createElement('spendSmartExport'); // Creates the root XML element
$root->setAttribute('user', $currentUser['username']); // Stores owner username on root
$root->setAttribute('currency', 'EGP'); // Stores currency used by the app
$root->setAttribute('exportedAt', date('c')); // Stores export timestamp in ISO format
$dom->appendChild($root); // Attaches root element to the XML document

$ruleEl = $dom->createElement('budgetRule'); // Creates element for user's budget rule
$ruleEl->setAttribute('needs', (string) (int) $currentUser['needs']); // Adds Needs percentage
$ruleEl->setAttribute('wants', (string) (int) $currentUser['wants']); // Adds Wants percentage
$ruleEl->setAttribute('savings', (string) (int) $currentUser['savings']); // Adds Savings percentage
$root->appendChild($ruleEl); // Adds budgetRule inside the root element

$listEl = $dom->createElement('transactions'); // Creates container for transaction rows
$listEl->setAttribute('count', (string) count($rows)); // Adds total number of exported rows
$root->appendChild($listEl); // Adds transactions container to root

foreach ($rows as $row) { // Loops through each transaction to create XML nodes
  $txEl = $dom->createElement('transaction'); // Creates one transaction element
  $txEl->setAttribute('id', (string) (int) $row['id']); // Adds database row ID attribute
  $txEl->setAttribute('type', $row['type']); // Adds income or expense type attribute

  $descEl = $dom->createElement('description'); // Creates description child tag
  $descEl->appendChild($dom->createTextNode($row['text'])); // Safely escapes description text
  $txEl->appendChild($descEl); // Adds description inside transaction tag

  $catEl = $dom->createElement('category'); // Creates category child tag
  $catEl->appendChild($dom->createTextNode($row['category'])); // Safely escapes category text
  $txEl->appendChild($catEl); // Adds category inside transaction tag

  $amtEl = $dom->createElement('amount'); // Creates amount child tag
  $amtEl->appendChild($dom->createTextNode((string) $row['amount'])); // Writes numeric amount
  $txEl->appendChild($amtEl); // Adds amount inside transaction tag

  $dateEl = $dom->createElement('date'); // Creates date child tag
  $dateEl->appendChild($dom->createTextNode($row['date'])); // Writes YYYY-MM-DD date
  $txEl->appendChild($dateEl); // Adds date inside transaction tag

  $listEl->appendChild($txEl); // Appends finished transaction node to the list
} // Ends transaction export loop

header('Content-Type: application/xml; charset=utf-8'); // Tells browser response is XML
if (isset($_GET['download']) && $_GET['download'] === '1') { // Checks if download mode requested
  header('Content-Disposition: attachment; filename="spend-smart-transactions.xml"'); // Prompts file download
} // Ends download header check

echo $dom->saveXML(); // Outputs the complete formatted XML document
exit; // Stops script execution cleanly
/* Ends export.php */ ?>
