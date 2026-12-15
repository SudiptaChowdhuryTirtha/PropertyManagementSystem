    <section>
      <h2>My Appointments</h2>
      <p class="intro">Track your visit requests. The owner updates the status after checking them.</p>
      <p class="legend">
        <span class="status Pending">Pending</span> waiting for owner
        <span class="status Approved">Approved</span> visit confirmed
        <span class="status Rejected">Rejected</span> owner declined
      </p>

      <div class="filter-buttons">
        <?php foreach ($statuses as $s): ?>
          <a href="index.php?page=appointments&status=<?= $s ?>" class="<?php if ($s === $status) echo "selected"; ?>"><?= $s ?> (<?= $counts[$s] ?>)</a>
        <?php endforeach; ?>
      </div>

      <table class="appt-table">
        <thead>
          <tr>
            <th>Property</th>
            <th>Date</th>
            <th>Time</th>
            <th>Note</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($list as $a): ?>
            <tr>
              <td><strong><?= htmlspecialchars($a["property"]) ?></strong></td>
              <td><?= htmlspecialchars($a["date"]) ?></td>
              <td><?= htmlspecialchars($a["time"]) ?></td>
              <td><?= htmlspecialchars($a["note"]) ?></td>
              <td><span class="status <?= htmlspecialchars($a["status"]) ?>"><?= htmlspecialchars($a["status"]) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <?php if (count($list) === 0): ?>
        <p class="hint">No appointments found.</p>
      <?php endif; ?>
    </section>
