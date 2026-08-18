<?php
/*
Plugin Name: Dummy Arabic Data
Description: A simple plugin to insert Arabic dummy data (comments & posts) supporting featured images and custom demo content.
Version: 1.0.0
Author: iBazzo
Text Domain: dummy-arabic-data
*/

if (! defined('ABSPATH')) exit;

add_action('plugins_loaded', function () {
   load_plugin_textdomain('dummy-arabic-data', false, dirname(plugin_basename(__FILE__)) . '/languages');
});

// Admin menu
add_action('admin_menu', function () {
   add_menu_page(
      __('Dummy Arabic Data', 'dummy-arabic-data'),
      __('Dummy Arabic Data', 'dummy-arabic-data'),
      'manage_options',
      'dummy-arabic-data',
      'dummy_arabic_data_page'
   );
});

function dummy_arabic_data_page()
{
?>
   <div class="wrap">
      <h1><?php _e('Insert Dummy Arabic Data', 'dummy-arabic-data'); ?></h1>

      <hr>

      <!-- Section 1: Insert Posts -->
      <h2><?php _e('1. Insert Dummy Posts', 'dummy-arabic-data'); ?></h2>
      <form method="post">
         <?php wp_nonce_field('dummy_arabic_data_posts_nonce', 'posts_nonce'); ?>

         <p>
            <label for="titles"><?php _e('Post Titles (each title in a new line):', 'dummy-arabic-data'); ?></label><br>
            <textarea name="titles" rows="6" cols="60" required></textarea>
         </p>
         <p class="description">
            <strong><?php _e('Note:', 'dummy-arabic-data'); ?></strong> <?php _e('To prevent server timeouts from fetching images, try inserting no more than 5-10 posts at a time.', 'dummy-arabic-data'); ?>
         </p>

         <p>
            <label for="category"><?php _e('Select Category:', 'dummy-arabic-data'); ?></label><br>
            <?php
            wp_dropdown_categories(array(
               'show_option_all' => __('— Select —', 'dummy-arabic-data'),
               'taxonomy'        => 'category',
               'name'            => 'category_id',
               'orderby'         => 'name',
               'hide_empty'      => false,
            ));
            ?>
         </p>

         <p><input type="submit" name="insert_dummy_posts" class="button button-primary" value="<?php _e('Insert Posts', 'dummy-arabic-data'); ?>"></p>
      </form>

      <hr>

      <!-- Section 2: Insert Comments -->
      <h2><?php _e('2. Insert Dummy Comments', 'dummy-arabic-data'); ?></h2>
      <form method="post">
         <?php wp_nonce_field('dummy_arabic_data_comments_nonce', 'comments_nonce'); ?>
         <p><?php _e('This will add a random Arabic comment to all published posts that do not already have one. It is safe to run multiple times.', 'dummy-arabic-data'); ?></p>
         <p><input type="submit" name="insert_dummy_comments" class="button button-secondary" value="<?php _e('Insert Comments', 'dummy-arabic-data'); ?>"></p>
      </form>
   </div>
<?php
}

// Handle form submissions
add_action('admin_init', function () {

   // 1. Handle Post Insertion
   if (isset($_POST['insert_dummy_posts']) && isset($_POST['posts_nonce']) && wp_verify_nonce($_POST['posts_nonce'], 'dummy_arabic_data_posts_nonce')) {

      $titles_text = sanitize_textarea_field($_POST['titles']);
      $titles = array_filter(array_map('trim', explode("\n", $titles_text)));
      $category_id = intval($_POST['category_id']);

      $content_file = plugin_dir_path(__FILE__) . 'demo-content.txt';
      $content = file_exists($content_file) ? file_get_contents($content_file) : 'نص تجريبي';

      $inserted_posts = 0;

      foreach ($titles as $title) {
         $post_id = wp_insert_post(array(
            'post_title'    => sanitize_text_field($title),
            'post_content'  => wp_kses_post($content),
            'post_excerpt'  => wp_trim_words($content, 20),
            'post_status'   => 'publish',
            'post_author'   => get_current_user_id(),
            'post_category' => array($category_id),
         ));

         if ($post_id) {
            $inserted_posts++;

            // Get random image from Picsum
            $image_url = 'https://picsum.photos/550/400?random=' . rand(1, 9999);
            $image_data = wp_remote_get($image_url, array('timeout' => 15));

            if (!is_wp_error($image_data)) {
               $image_contents = wp_remote_retrieve_body($image_data);
               $upload = wp_upload_bits('dummy-' . uniqid() . '.jpg', null, $image_contents);

               if (!$upload['error']) {
                  $wp_filetype = wp_check_filetype($upload['file'], null);
                  $attachment = array(
                     'post_mime_type' => $wp_filetype['type'],
                     'post_title'     => sanitize_file_name(basename($upload['file'])),
                     'post_content'   => '',
                     'post_status'    => 'inherit'
                  );
                  $attach_id = wp_insert_attachment($attachment, $upload['file'], $post_id);
                  require_once(ABSPATH . 'wp-admin/includes/image.php');
                  $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
                  wp_update_attachment_metadata($attach_id, $attach_data);
                  set_post_thumbnail($post_id, $attach_id);
               }
            }
         }
      }

      add_action('admin_notices', function () use ($inserted_posts) {
         /* translators: %d: Number of dummy posts inserted */
         echo '<div class="notice notice-success is-dismissible"><p>' . sprintf(__('%d dummy posts inserted successfully!', 'dummy-arabic-data'), $inserted_posts) . '</p></div>';
      });
   }

   // 2. Handle Comment Insertion
   if (isset($_POST['insert_dummy_comments']) && isset($_POST['comments_nonce']) && wp_verify_nonce($_POST['comments_nonce'], 'dummy_arabic_data_comments_nonce')) {

      $comments = [
         "مقال رائع جدًا، استفدت كثيرًا من المعلومات الواردة فيه.",
         "طرح مميز وأسلوب سلس في إيصال الفكرة، شكرًا لك.",
         "موضوع مهم ويستحق القراءة، بارك الله فيك.",
         "شرح واضح ومبسط، أتمنى نشر المزيد من هذه المواضيع.",
         "أحببت طريقة عرضك للموضوع، استمر على هذا النهج.",
         "معلومات قيمة وأسلوب شيق، في انتظار المزيد.",
         "مقال ممتاز، لخص الفكرة بشكل دقيق ومفيد.",
         "طرحك مميز، وأسلوبك في الكتابة يشجع على المتابعة.",
         "أفكار جديدة ومفيدة جدًا، شكراً لمجهودك.",
         "محتوى مفيد ويستحق المشاركة، جزاك الله خيرًا."
      ];

      $posts = get_posts([
         'numberposts' => -1,
         'post_type'   => 'post',
         'post_status' => 'publish',
      ]);

      $inserted_comments = 0;

      foreach ($posts as $post) {
         $existing = get_comments(['post_id' => $post->ID, 'count' => true]);

         // Insert comment only if post doesn't already have one
         if ($existing == 0) {
            $comment_content = $comments[array_rand($comments)];

            $data = [
               'comment_post_ID'      => $post->ID,
               'comment_author'       => 'زائر',
               'comment_author_email' => 'example' . rand(1000, 9999) . '@example.com',
               'comment_author_url'   => '',
               'comment_content'      => $comment_content,
               'comment_type'         => 'comment',
               'comment_parent'       => 0,
               'user_id'              => 0,
               'comment_approved'     => 1,
            ];

            wp_insert_comment($data);
            $inserted_comments++;
         }
      }

      add_action('admin_notices', function () use ($inserted_comments) {
         /* translators: %d: Number of dummy comments inserted */
         echo '<div class="notice notice-success is-dismissible"><p>' . sprintf(__('%d dummy comments inserted successfully!', 'dummy-arabic-data'), $inserted_comments) . '</p></div>';
      });
   }
});
