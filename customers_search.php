<?php
include('config.php');

$search = "";
if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
}

$query = "SELECT * FROM customers 
          WHERE name LIKE '%$search%' OR contact LIKE '%$search%' 
          ORDER BY id DESC LIMIT 20";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $id = (int)$row['id'];
        // Escape for attributes with ENT_QUOTES
        $name_attr = htmlspecialchars($row['name'], ENT_QUOTES);
        $contact_attr = htmlspecialchars($row['contact'], ENT_QUOTES);
        // Escape for visible cell text
        $name_cell = htmlspecialchars($row['name']);
        $contact_cell = htmlspecialchars($row['contact']);
        $date = htmlspecialchars($row['created_at']);

        // NOTE: NO inline onclick here — let document-level delegation handle stopPropagation
        echo "<tr class='clickable-row' data-href=\"view_customer.php?id={$id}\">
                <td>{$id}</td>
                <td>{$name_cell}</td>
                <td>{$contact_cell}</td>
                <td>{$date}</td>
                <td>
                  <button class='btn btn-sm btn-primary editBtn'
                          data-id='{$id}'
                          data-name=\"{$name_attr}\"
                          data-contact=\"{$contact_attr}\">
                    Edit
                  </button>
                </td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='5' class='text-muted'>No customers found.</td></tr>";
}
?>
