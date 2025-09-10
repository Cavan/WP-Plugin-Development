# CSV Importer for Bricks Builder

A WordPress plugin to import location data from a CSV file and create/update pages, specifically designed for the Bricks page builder.

## How it Works with Bricks Builder

This plugin is built to work directly with the Bricks page builder's data structure. Instead of adding raw HTML to the standard WordPress content area (which would break a Bricks layout), this plugin interacts with the data Bricks stores in the post meta table.

Specifically, it reads and writes to the `_bricks_page_content_2` meta field. When you upload a CSV, the plugin:
1.  Reads the location data.
2.  Generates a PHP array that represents native Bricks elements (a "Heading" element for the location name and a "Text" element for the address).
3.  Adds this array to the page's Bricks element tree.

This ensures that the content is added as native Bricks widgets, which you can then see and style within the Bricks editor.

## Installation

1.  Download the plugin files.
2.  Upload the `csv-importer` directory to the `/wp-content/plugins/` directory on your WordPress site.
3.  Activate the plugin through the 'Plugins' menu in WordPress.

## How to Use

1.  **Prepare your CSV file.** The file must have a header row with the following column names: `Name`, `Address`, `City`, `State`, `Zip`.
2.  In your WordPress admin dashboard, navigate to **CSV Importer** in the left-hand menu.
3.  Click the "Choose File" button and select your CSV file.
4.  Click the "Upload" button.

The plugin will then process the file. For each row in your CSV:
- It will look for a page with a title matching the `City` value.
- If a page doesn't exist, it will be created.
- The location `Name` and `Address` will be added to the city page as Bricks elements.
- If a location with the same `Name` already exists on the page, it will be skipped to avoid duplicates.

### Sample CSV Format

```csv
Name,Address,City,State,Zip
"Store 1","123 Main St","Anytown","CA","12345"
"Store 2","456 Oak Ave","Anytown","CA","12345"
"Store 3","789 Pine Ln","Someville","TX","67890"
```

## Configuration & Customization

If you need to make changes to the plugin's behavior, you can edit the `csv-importer/csv-importer.php` file.

### Changing the CSV Column Names

The plugin expects the column names `Name`, `City`, `Address`, etc. If your CSV uses different names, you will need to update them in the code. Look for the `$row[...]` variables inside the following functions and change the key to match your CSV header:
- `csv_importer_create_or_update_page`
- `csv_importer_generate_location_elements`

For example, if your city column is named `LocationCity`, you would change `$city = $row['City'];` to `$city = $row['LocationCity'];`.

### Changing the Generated Bricks Elements

If you want to change how the location data is displayed (e.g., use a different heading size, add a container, etc.), you will need to modify the `csv_importer_generate_location_elements()` function. This function returns an array of Bricks elements. You can add, remove, or modify the elements in this array to change the output.
