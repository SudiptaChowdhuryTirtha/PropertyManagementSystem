    <section>
      <h2>Book an Appointment</h2>
      <p class="intro">Pick a property, a date and a time slot. You can add a note for the owner.</p>

      <div class="book-layout">
        <form method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
          <fieldset>
            <legend>Appointment Details</legend>
            <table class="form-table">
              <tr>
                <td><label for="property_id">Property</label></td>
                <td>
                  <select id="property_id" name="property_id" required>
                    <option value="">-- Select Property --</option>
                    <?php foreach ($all as $p): ?>
                      <option value="<?= $p["id"] ?>" <?php if ($p["id"] == $propertyId) echo "selected"; ?>>
                        <?= htmlspecialchars($p["title"]) ?> (<?= htmlspecialchars($p["location"]) ?>)
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <span class="error"><?= $propertyErr ?></span>
                </td>
              </tr>
              <tr>
                <td><label for="date">Date</label></td>
                <td>
                  <input type="date" id="date" name="date" value="<?= htmlspecialchars($date) ?>" required>
                  <span class="error"><?= $dateErr ?></span>
                </td>
              </tr>
              <tr>
                <td><label for="time">Time</label></td>
                <td>
                  <select id="time" name="time" required>
                    <option value="">-- Select Time --</option>
                    <?php foreach ($times as $t): ?>
                      <option value="<?= $t ?>" <?php if ($t === $time) echo "selected"; ?>><?= $t ?></option>
                    <?php endforeach; ?>
                  </select>
                  <span class="error"><?= $timeErr ?></span>
                </td>
              </tr>
              <tr>
                <td><label for="note">Note</label></td>
                <td>
                  <textarea id="note" name="note" rows="3" cols="30"
                            placeholder="Write a note (optional)"
                            onkeyup="countNote()"><?= htmlspecialchars($note) ?></textarea>
                  <p id="noteCount" class="hint">0 / 100 characters</p>
                  <span class="error"><?= $noteErr ?></span>
                </td>
              </tr>
            </table>
            <p class="error"><?= $bookErr ?></p>
            <input type="submit" name="book" value="Book Appointment" class="btn">
            <input type="reset" value="Clear" class="btn clear">
          </fieldset>
        </form>

        <div class="info-box">
          <h3>How it works</h3>
          <ol>
            <li>Choose a property from the list.</li>
            <li>Pick a date and a time slot.</li>
            <li>Your request goes to the owner as <strong>Pending</strong>.</li>
            <li>Check <strong>My Appointments</strong> to see if it is approved.</li>
          </ol>
        </div>
      </div>
    </section>
