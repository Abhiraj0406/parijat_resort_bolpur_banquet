<?php
// admin/includes/footer.php
if (!isset($site_settings) && isset($pdo)) {
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key IN ('developer_name', 'developer_url', 'resort_name')");
        while ($row = $stmt->fetch()) {
            $site_settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (\Throwable $e) {}
}
$admin_dev_name   = !empty($site_settings['developer_name']) ? $site_settings['developer_name'] : 'AI Digital Innovation';
$admin_dev_url    = !empty($site_settings['developer_url'])  ? $site_settings['developer_url']  : 'https://aidigitalinnovation.com/';
$admin_resort_name = !empty($site_settings['resort_name'])   ? $site_settings['resort_name']   : 'Parijat Resort Bolpur';
?>
            <!-- Admin Panel Bottom Footer -->
            <footer class="mt-5 py-3 border-top text-center" style="border-color: rgba(0,0,0,0.07) !important; font-size: 13px; color: #64748b;">
                <span>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($admin_resort_name); ?>.</span>
                <span class="mx-2">&bull;</span>
                <span>Design &amp; Developed by <a href="<?php echo htmlspecialchars($admin_dev_url); ?>" target="_blank" rel="noopener noreferrer" style="color: #16a34a; text-decoration: underline; font-weight: 500;"><?php echo htmlspecialchars($admin_dev_name); ?></a></span>
            </footer>
        </div>
        <!-- END: Main Body Padding -->

    </div>
    <!-- END: Main Content Area -->

    <!-- Local Bootstrap bundle -->
    <script src="assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom layout interaction scripts -->
    <script src="assets/js/main.js"></script>
    
    <!-- Auto Image Size Reducer (High Quality <= 100KB) for all image inputs -->
    <script src="assets/js/image-reducer.js"></script>
    
</body>
</html>


