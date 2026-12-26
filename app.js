/* ===== Spend Smart — Lightweight UI Helpers ===== */
// Runs only small browser enhancements; PHP and MySQL handle all data and auth.

const CATS = { // Maps each category to its budget group for the Add page dropdown
  Salary: "income", // Income category for salary
  Freelance: "income", // Income category for freelance work
  Rent: "needs", // Needs expense category for rent
  Food: "needs", // Needs expense category for food
  Transport: "needs", // Needs expense category for transport
  Bills: "needs", // Needs expense category for bills
  Shopping: "wants", // Wants expense category for shopping
  Fun: "wants", // Wants expense category for fun
  Subscriptions: "wants", // Wants expense category for subscriptions
  Savings: "savings" // Savings category for savings contributions
}; // Ends category mapping object

const typeSelect = document.getElementById("type"); // Gets Type dropdown on add.php
const catSelect = document.getElementById("category"); // Gets Category dropdown on add.php

if (typeSelect && catSelect) { // Runs only on add.php where both dropdowns exist
  const initialCategory = catSelect.dataset.selected || ""; // Remembers posted category after an error
  let activeCats = CATS; // Uses fallback category map by default
  if (catSelect.dataset.cats) { // Checks if PHP passed categories from categories.xml
    try { // Safely parses JSON category map from data attribute
      const parsed = JSON.parse(catSelect.dataset.cats); // Converts JSON string to JS object
      if (parsed && typeof parsed === "object") activeCats = parsed; // Uses XML-loaded categories
    } catch (err) { // Ignores invalid JSON safely and keeps fallback
      activeCats = CATS; // Falls back to built-in category list
    } // Ends JSON parse check
  } // Ends data-cats check

  function fillCategories(preferred) { // Updates category options to match Expense or Income
    const isIncome = typeSelect.value === "income"; // Checks if Income is currently picked
    catSelect.innerHTML = ""; // Clears previous dropdown options
    Object.keys(activeCats) // Loops through all category names from XML or fallback
      .filter(name => (activeCats[name] === "income") === isIncome) // Keeps only matching categories
      .forEach(name => { // Adds each valid category as an option
        const opt = new Option(name, name, false, name === preferred); // Marks preferred option selected
        catSelect.add(opt); // Appends option to the Category dropdown
      }); // Ends category loop
  } // Ends fillCategories()

  typeSelect.addEventListener("change", () => fillCategories("")); // Refreshes list when Type changes
  fillCategories(initialCategory); // Runs once on page load to sync options
} // Ends Add page category helper

document.querySelectorAll(".bar-fill[data-pct]").forEach(bar => { // Finds all budget progress bars
  bar.style.width = bar.dataset.pct + "%"; // Sets bar width smoothly without inline HTML styles
}); // Ends progress bar loop

document.querySelectorAll(".auto-submit").forEach(control => { // Finds month and filter controls
  control.addEventListener("change", () => { // Submits parent form automatically on change
    if (control.form) control.form.submit(); // Reloads page with the new query value
  }); // Ends change listener
}); // Ends auto-submit loop

document.querySelectorAll(".confirm-btn").forEach(btn => { // Finds delete buttons needing confirmation
  btn.addEventListener("click", event => { // Asks user before deleting data
    const message = btn.dataset.confirm || "Are you sure?"; // Reads custom confirmation text
    if (!confirm(message)) event.preventDefault(); // Stops form submit if user clicks Cancel
  }); // Ends click listener
}); // Ends confirmation button loop
