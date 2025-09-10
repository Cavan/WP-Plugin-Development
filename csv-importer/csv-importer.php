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

// Function to create or update a page
function csv_importer_create_or_update_page($row) {
    $city = $row['City'];
    $page = get_page_by_title($city, OBJECT, 'page');

    $location_data = sprintf(
        "<div>\n<strong>%s</strong>\n<p>%s, %s, %s</p>\n</div>",
        $row['Name'],
        $row['Address'],
        $row['State'],
        $row['Zip']
    );

    if ($page) {
        // Page exists, update it
        $content = $page->post_content;
        if (strpos($content, $location_data) === false) {
            $content .= $location_data;
            $updated_page = array(
                'ID' => $page->ID,
                'post_content' => $content,
            );
            wp_update_post($updated_page);
        }
    } else {
        // Page doesn't exist, create it
        $new_page = array(
            'post_title' => $city,
            'post_content' => $location_data,
            'post_status' => 'publish',
            'post_type' => 'page',
        );
        wp_insert_post($new_page);
    }
}
?>
