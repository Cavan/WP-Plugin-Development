<?php
/**
 * Plugin Name: CSV Importer
 * Description: A simple plugin to import Google Maps data from a CSV file and create pages for each city.
 * Version: 1.0
 * Author: Jules
 */

// Hook to add the admin menu
add_action('admin_menu', 'csv_importer_admin_menu');

// Function to create the admin menu
function csv_importer_admin_menu() {
    add_menu_page(
        'CSV Importer',
        'CSV Importer',
        'manage_options',
        'csv-importer',
        'csv_importer_admin_page',
        'dashicons-upload'
    );
}

// Function to display the admin page
function csv_importer_admin_page() {
    ?>
    <div class="wrap">
        <h1>CSV Importer</h1>
        <p>Upload your CSV file to import Google Maps data.</p>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field('csv_importer_upload', 'csv_importer_nonce'); ?>
            <input type="file" name="csv_file" />
            <?php submit_button('Upload'); ?>
        </form>
    </div>
    <?php
}

// Hook to handle the file upload
add_action('admin_init', 'csv_importer_handle_upload');

// Function to handle the file upload
function csv_importer_handle_upload() {
    if (isset($_POST['csv_importer_nonce']) && wp_verify_nonce($_POST['csv_importer_nonce'], 'csv_importer_upload') && isset($_FILES['csv_file'])) {
        $file = $_FILES['csv_file'];

        // Check for errors
        if ($file['error']) {
            // Handle error
            return;
        }

        // Check file type
        $filetype = wp_check_filetype($file['name'], array('csv' => 'text/csv'));
        if ($filetype['ext'] !== 'csv') {
            // Handle invalid file type
            return;
        }

        // Move the uploaded file
        $upload_dir = wp_upload_dir();
        $temp_path = $upload_dir['basedir'] . '/csv_importer_temp.csv';
        if (!move_uploaded_file($file['tmp_name'], $temp_path)) {
            // Handle failed move
            return;
        }

        // Now that the file is uploaded, we can process it.
        csv_importer_process_csv($temp_path);
    }
}

// Function to process the CSV file
function csv_importer_process_csv($file_path) {
    if (($handle = fopen($file_path, "r")) !== FALSE) {
        // Get the header row
        $header = fgetcsv($handle);

        while (($data = fgetcsv($handle)) !== FALSE) {
            $row = array_combine($header, $data);
            csv_importer_create_or_update_page($row);
        }
        fclose($handle);

        // Delete the temporary file
        unlink($file_path);
    }
}

/**
 * Creates or updates a Bricks-compatible page with location data.
 * This function acts as a router, checking if a page for the given city
 * already exists and calling the appropriate function to handle creation or update.
 * @param array $row The data row from the CSV.
 */
function csv_importer_create_or_update_page($row) {
    $city = $row['City'];
    $page = get_page_by_title($city, OBJECT, 'page');

    if ($page) {
        // Page exists, update it with Bricks data
        csv_importer_update_bricks_page($page->ID, $row);
    } else {
        // Page doesn't exist, create it with Bricks data
        csv_importer_create_bricks_page($city, $row);
    }
}

/**
 * Creates a new WordPress page and populates it with initial Bricks content.
 * It sets the '_bricks_page_content_2' meta field which Bricks uses to store its page structure.
 * @param string $city The title of the page.
 * @param array $row The data row from the CSV, containing the first location for this city.
 */
function csv_importer_create_bricks_page($city, $row) {
    // Create the post
    $new_page_id = wp_insert_post(array(
        'post_title'   => $city,
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ));

    if ($new_page_id && !is_wp_error($new_page_id)) {
        $bricks_content = csv_importer_generate_location_elements($row);
        update_post_meta($new_page_id, '_bricks_page_content_2', $bricks_content);
    }
}

/**
 * Updates an existing Bricks page by appending new location elements.
 * It reads the existing Bricks data from post meta, checks for duplicates based on the location name,
 * and if no duplicate is found, merges the new location elements into the array.
 * @param int $page_id The ID of the page to update.
 * @param array $row The data row from the CSV.
 */
function csv_importer_update_bricks_page($page_id, $row) {
    $bricks_content = get_post_meta($page_id, '_bricks_page_content_2', true);
    if (!is_array($bricks_content)) {
        $bricks_content = [];
    }

    // Check for duplicates
    $location_name = $row['Name'];
    foreach ($bricks_content as $element) {
        if ($element['name'] === 'heading' && isset($element['settings']['text']) && $element['settings']['text'] === $location_name) {
            // Duplicate found, do not add
            return;
        }
    }

    $new_elements = csv_importer_generate_location_elements($row);
    $bricks_content = array_merge($bricks_content, $new_elements);
    update_post_meta($page_id, '_bricks_page_content_2', $bricks_content);
}

/**
 * Generates the Bricks element array for a given location.
 * This structure represents a Heading element and a Text element in Bricks.
 * A unique ID is generated for each element, which is required by Bricks.
 * @param array $row The data row from the CSV.
 * @return array A list containing two Bricks element arrays (a heading and a text).
 */
function csv_importer_generate_location_elements($row) {
    $name_element_id = substr(md5(uniqid()), 0, 6);
    $address_element_id = substr(md5(uniqid()), 0, 6);

    $location_name = $row['Name'];
    $location_address = sprintf("%s, %s, %s", $row['Address'], $row['State'], $row['Zip']);

    return [
        [
            'id' => $name_element_id,
            'name' => 'heading',
            'parent' => 0,
            'children' => [],
            'settings' => [
                'text' => $location_name,
                'tag' => 'h2',
            ],
        ],
        [
            'id' => $address_element_id,
            'name' => 'text',
            'parent' => 0,
            'children' => [],
            'settings' => [
                'text' => $location_address,
            ],
        ],
    ];
}
?>
