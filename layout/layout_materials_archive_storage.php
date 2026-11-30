<?php

function ensure_layout_materials_archive_table(mysqli $conn): void
{
    $result = $conn->query(
        "CREATE TABLE IF NOT EXISTS `layout_materials_archive` ("
        . "`archive_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,"
        . "`material` TEXT NOT NULL,"
        . "`quantity` TEXT NOT NULL,"
        . "`measurement` VARCHAR(32) NOT NULL DEFAULT 'piece/s',"
        . "`deleted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,"
        . "PRIMARY KEY (`archive_id`)"
        . ") ENGINE=InnoDB"
    );
    if ($result === false) {
        throw new mysqli_sql_exception($conn->error);
    }

    $columns = $conn->query("SHOW COLUMNS FROM `layout_materials_archive`");
    if ($columns === false) {
        throw new mysqli_sql_exception($conn->error);
    }
    $has_measurement = false;
    while ($column = $columns->fetch_assoc()) {
        if ((string) ($column["Field"] ?? "") === "measurement") {
            $has_measurement = true;
            break;
        }
    }
    $columns->close();

    if (!$has_measurement) {
        $result = $conn->query(
            "ALTER TABLE `layout_materials_archive` "
            . "ADD COLUMN `measurement` VARCHAR(32) NOT NULL DEFAULT 'piece/s' AFTER `quantity`"
        );
        if ($result === false) {
            throw new mysqli_sql_exception($conn->error);
        }
    }
}
