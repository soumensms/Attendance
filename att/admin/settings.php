<?php
// Handle POST for locations and settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../db.php';
    
    if (isset($_POST['save_attendance_settings'])) {
        $in_time = $_POST['default_in_time'];
        $out_time = $_POST['default_out_time'];
        
        $stmt = $conn->prepare("INSERT INTO attendance_settings (setting_key, setting_value) VALUES ('default_in_time', ?), ('default_out_time', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        
        // We need to execute separately or use a loop for ON DUPLICATE KEY with multiple values if not structured correctly.
        // Simplified approach:
        $stmt = $conn->prepare("INSERT INTO attendance_settings (setting_key, setting_value) VALUES ('default_in_time', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("ss", $in_time, $in_time);
        $stmt->execute();
        
        $stmt = $conn->prepare("INSERT INTO attendance_settings (setting_key, setting_value) VALUES ('default_out_time', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->bind_param("ss", $out_time, $out_time);
        $stmt->execute();
        
        header('Location: settings.php?tab=attendance&success=1');
        exit;
    }
    if (isset($_POST['delete_location'])) {
        $location_id = (int)$_POST['location_id'];
        $conn->query("DELETE FROM locations WHERE location_id = $location_id");
        header('Location: settings.php?tab=locations');
        exit;
    }
    if (isset($_POST['edit_location'])) {
        $location_id = (int)$_POST['location_id'];
        $location_name = $conn->real_escape_string($_POST['location_name']);
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $description = $conn->real_escape_string($_POST['description']);
        $conn->query("UPDATE locations SET location_name='$location_name', latitude='$latitude', longitude='$longitude', description='$description' WHERE location_id=$location_id");
        header('Location: settings.php?tab=locations');
        exit;
    }
    if (isset($_POST['add_location'])) {
        $location_name = $conn->real_escape_string($_POST['location_name']);
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        $description = $conn->real_escape_string($_POST['description']);
        $conn->query("INSERT INTO locations (location_name, latitude, longitude, description) VALUES ('$location_name', '$latitude', '$longitude', '$description')");
        header('Location: settings.php?tab=locations');
        exit;
    }
}

require_once __DIR__ . '/../db.php';

$tab = $_GET['tab'] ?? 'general';

$page_title = 'Settings';
$active_page = 'settings';
require __DIR__ . '/includes/header.php';

// Query locations
$locations = $conn->query("SELECT * FROM locations ORDER BY location_name");

// Query Attendance Settings
$settings_res = $conn->query("SELECT * FROM attendance_settings");
$attendance_settings = [];
while ($row = $settings_res->fetch_assoc()) {
    $attendance_settings[$row['setting_key']] = $row['setting_value'];
}
$default_in_time = $attendance_settings['default_in_time'] ?? '09:00:00';
$default_out_time = $attendance_settings['default_out_time'] ?? '18:00:00';
?>
<div class="container py-4">
  <div class="card">
    <div class="card-body">
      <h2 class="text-center">Settings</h2>
      <ul class="nav nav-tabs" id="settingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
          <button class="nav-link <?php echo $tab === 'general' ? 'active' : ''; ?>" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="<?php echo $tab === 'general' ? 'true' : 'false'; ?>">General</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link <?php echo $tab === 'notifications' ? 'active' : ''; ?>" id="notifications-tab" data-bs-toggle="tab" data-bs-target="#notifications" type="button" role="tab" aria-controls="notifications" aria-selected="<?php echo $tab === 'notifications' ? 'true' : 'false'; ?>">Notifications</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link <?php echo $tab === 'security' ? 'active' : ''; ?>" id="security-tab" data-bs-toggle="tab" data-bs-target="#security" type="button" role="tab" aria-controls="security" aria-selected="<?php echo $tab === 'security' ? 'true' : 'false'; ?>">Security</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link <?php echo $tab === 'locations' ? 'active' : ''; ?>" id="locations-tab" data-bs-toggle="tab" data-bs-target="#locations" type="button" role="tab" aria-controls="locations" aria-selected="<?php echo $tab === 'locations' ? 'true' : 'false'; ?>">Locations</button>
        </li>
        <li class="nav-item" role="presentation">
          <button class="nav-link <?php echo $tab === 'attendance' ? 'active' : ''; ?>" id="attendance-tab" data-bs-toggle="tab" data-bs-target="#attendance" type="button" role="tab" aria-controls="attendance" aria-selected="<?php echo $tab === 'attendance' ? 'true' : 'false'; ?>">Attendance</button>
        </li>
      </ul>
      <div class="tab-content" id="settingsTabsContent">
        <div class="tab-pane fade <?php echo $tab === 'general' ? 'show active' : ''; ?>" id="general" role="tabpanel" aria-labelledby="general-tab">
          <form id="generalSettingsForm">
            <div class="mb-3">
              <label for="siteName" class="form-label">Site Name</label>
              <input type="text" class="form-control" id="siteName" name="siteName" placeholder="Enter site name">
            </div>
            <div class="mb-3">
              <label for="siteURL" class="form-label">Site URL</label>
              <input type="url" class="form-control" id="siteURL" name="siteURL" placeholder="Enter site URL">
            </div>
            <button type="button" class="btn btn-primary" onclick="saveSettings('generalSettingsForm')">Save</button>
          </form>
        </div>
        <div class="tab-pane fade <?php echo $tab === 'notifications' ? 'show active' : ''; ?>" id="notifications" role="tabpanel" aria-labelledby="notifications-tab">
          <form id="notificationSettingsForm">
            <div class="mb-3">
              <label for="emailNotifications" class="form-label">Email Notifications</label>
              <select class="form-select" id="emailNotifications" name="emailNotifications">
                <option value="enabled">Enabled</option>
                <option value="disabled">Disabled</option>
              </select>
            </div>
            <button type="button" class="btn btn-primary" onclick="saveSettings('notificationSettingsForm')">Save</button>
          </form>
        </div>
        <div class="tab-pane fade <?php echo $tab === 'security' ? 'show active' : ''; ?>" id="security" role="tabpanel" aria-labelledby="security-tab">
          <form id="securitySettingsForm">
            <div class="mb-3">
              <label for="passwordPolicy" class="form-label">Password Policy</label>
              <select class="form-select" id="passwordPolicy" name="passwordPolicy">
                <option value="strong">Strong</option>
                <option value="medium">Medium</option>
                <option value="weak">Weak</option>
              </select>
            </div>
            <button type="button" class="btn btn-primary" onclick="saveSettings('securitySettingsForm')">Save</button>
          </form>
        </div>
        <div class="tab-pane fade <?php echo $tab === 'attendance' ? 'show active' : ''; ?>" id="attendance" role="tabpanel" aria-labelledby="attendance-tab">
          <form method="post" class="py-3">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="default_in_time" class="form-label">Standard In Time (Late if after this)</label>
                <input type="time" class="form-control" id="default_in_time" name="default_in_time" value="<?php echo htmlspecialchars($default_in_time); ?>" required>
              </div>
              <div class="col-md-6 mb-3">
                <label for="default_out_time" class="form-label">Standard Out Time (Cannot punch out before this)</label>
                <input type="time" class="form-control" id="default_out_time" name="default_out_time" value="<?php echo htmlspecialchars($default_out_time); ?>" required>
              </div>
            </div>
            <button type="submit" name="save_attendance_settings" class="btn btn-primary">Save Attendance Settings</button>
          </form>
        </div>
      </div>
          <div class="d-flex justify-content-between mb-3">
            <h5>Manage Locations</h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addLocationModal">Add New Location</button>
          </div>
          <div class="table-responsive">
            <table class="table table-striped">
              <thead>
                <tr>
                  <th>Location Name</th>
                  <th>Latitude</th>
                  <th>Longitude</th>
                  <th>Description</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($location = $locations->fetch_assoc()): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($location['location_name']); ?></td>
                    <td><?php echo htmlspecialchars($location['latitude']); ?></td>
                    <td><?php echo htmlspecialchars($location['longitude']); ?></td>
                    <td><?php echo htmlspecialchars($location['description'] ?? ''); ?></td>
                    <td>
                      <button class="btn btn-sm btn-warning" onclick="editLocation(<?php echo $location['location_id']; ?>, '<?php echo addslashes($location['location_name']); ?>', '<?php echo $location['latitude']; ?>', '<?php echo $location['longitude']; ?>', '<?php echo addslashes($location['description'] ?? ''); ?>')">Edit</button>
                      <form method="post" style="display:inline;">
                        <input type="hidden" name="location_id" value="<?php echo $location['location_id']; ?>">
                        <button type="submit" name="delete_location" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure you want to delete this location?')">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Add Location Modal -->
<div class="modal fade" id="addLocationModal" tabindex="-1" aria-labelledby="addLocationModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="addLocationModalLabel">Add New Location</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <div class="modal-body">
          <div class="mb-3">
            <label for="add_location_name" class="form-label">Location Name</label>
            <input type="text" class="form-control" id="add_location_name" name="location_name" required>
          </div>
          <div class="mb-3">
            <label for="add_latitude" class="form-label">Latitude</label>
            <input type="number" step="0.000001" class="form-control" id="add_latitude" name="latitude" required>
          </div>
          <div class="mb-3">
            <label for="add_longitude" class="form-label">Longitude</label>
            <input type="number" step="0.000001" class="form-control" id="add_longitude" name="longitude" required>
          </div>
          <div class="mb-3">
            <label for="add_description" class="form-label">Description</label>
            <textarea class="form-control" id="add_description" name="description" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="add_location" class="btn btn-primary">Add Location</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Edit Location Modal -->
<div class="modal fade" id="editLocationModal" tabindex="-1" aria-labelledby="editLocationModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="editLocationModalLabel">Edit Location</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form method="post">
        <div class="modal-body">
          <input type="hidden" name="location_id" id="edit_location_id">
          <div class="mb-3">
            <label for="edit_location_name" class="form-label">Location Name</label>
            <input type="text" class="form-control" id="edit_location_name" name="location_name" required>
          </div>
          <div class="mb-3">
            <label for="edit_latitude" class="form-label">Latitude</label>
            <input type="number" step="0.000001" class="form-control" id="edit_latitude" name="latitude" required>
          </div>
          <div class="mb-3">
            <label for="edit_longitude" class="form-label">Longitude</label>
            <input type="number" step="0.000001" class="form-control" id="edit_longitude" name="longitude" required>
          </div>
          <div class="mb-3">
            <label for="edit_description" class="form-label">Description</label>
            <textarea class="form-control" id="edit_description" name="description" rows="3"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" name="edit_location" class="btn btn-primary">Save Changes</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function saveSettings(formId) {
  const form = document.getElementById(formId);
  const formData = new FormData(form);

  fetch('save_settings.php', {
    method: 'POST',
    body: formData
  })
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        alert('Settings saved successfully!');
      } else {
        alert('Error saving settings: ' + data.message);
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('An unexpected error occurred.');
    });
}

function editLocation(id, name, lat, lng, desc) {
  document.getElementById('edit_location_id').value = id;
  document.getElementById('edit_location_name').value = name;
  document.getElementById('edit_latitude').value = lat;
  document.getElementById('edit_longitude').value = lng;
  document.getElementById('edit_description').value = desc;
  new bootstrap.Modal(document.getElementById('editLocationModal')).show();
}

document.getElementById('addLocationModal').addEventListener('show.bs.modal', function () {
  document.getElementById('add_location_name').value = '';
  document.getElementById('add_latitude').value = '';
  document.getElementById('add_longitude').value = '';
  document.getElementById('add_description').value = '';
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>