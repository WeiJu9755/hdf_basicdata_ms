<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
	session_start();
}

$memberID = isset($_SESSION['memberID']) ? $_SESSION['memberID'] : '';
$powerkey = isset($_SESSION['powerkey']) ? $_SESSION['powerkey'] : '';
$fm = isset($_GET['fm']) ? $_GET['fm'] : '';

@include_once("/website/class/".$site_db."_info_class.php");

function holiday_import_escape($value) {
	return addslashes(trim((string)$value));
}

function holiday_import_normalize_header($value) {
	$value = preg_replace('/^\xEF\xBB\xBF/', '', trim((string)$value));
	$value = preg_replace('/[\s　_\-]+/u', '', $value);
	return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function holiday_import_find_column($headers, $aliases) {
	foreach ($headers as $index => $header) {
		if (in_array(holiday_import_normalize_header($header), $aliases, true)) {
			return $index;
		}
	}
	return -1;
}

function holiday_import_normalize_date($value) {
	$value = trim((string)$value);
	$value = preg_replace('/[^0-9]/', '', $value);
	if (strlen($value) != 8) {
		return '';
	}

	$date = substr($value, 0, 4).'-'.substr($value, 4, 2).'-'.substr($value, 6, 2);
	$d = DateTime::createFromFormat('Y-m-d', $date);
	return ($d && $d->format('Y-m-d') === $date) ? $date : '';
}

function holiday_import_parse_workday($value) {
	$value = trim((string)$value);
	$normalized = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);

	// 人事行政總處格式：0 表示上班，2 表示放假。
	if (in_array($normalized, array('0', '否', 'false', '上班', '工作日', 'workday'), true)) {
		return 1;
	}
	if (in_array($normalized, array('2', '1', '是', 'true', '放假', '假日', 'holiday'), true)) {
		return 0;
	}
	return null;
}

function holiday_import_read_csv($tmp_name) {
	$content = file_get_contents($tmp_name);
	if ($content === false || $content === '') {
		throw new Exception('無法讀取上傳的 CSV 檔案。');
	}

	if (function_exists('mb_detect_encoding')) {
		$encoding = mb_detect_encoding($content, array('UTF-8', 'BIG-5', 'CP950'), true);
		if ($encoding && strtoupper($encoding) !== 'UTF-8') {
			$content = mb_convert_encoding($content, 'UTF-8', $encoding);
		}
	}
	$content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

	$lines = preg_split('/\r\n|\n|\r/', $content);
	$lines = array_values(array_filter($lines, function ($line) {
		return trim($line) !== '';
	}));
	if (count($lines) < 2) {
		throw new Exception('CSV 沒有足夠的資料列。');
	}

	$headers = str_getcsv(array_shift($lines));
	$date_index = holiday_import_find_column($headers, array('西元日期', '日期', 'date'));
	$holiday_index = holiday_import_find_column($headers, array('是否放假', 'isholiday', '放假'));
	$week_index = holiday_import_find_column($headers, array('星期', 'week'));
	$description_index = holiday_import_find_column($headers, array('備註', 'description', '節日', 'name'));

	if ($date_index < 0 || $holiday_index < 0) {
		throw new Exception('CSV 必須包含「西元日期」及「是否放假」欄位。');
	}

	$calendar = array();
	foreach ($lines as $line_number => $line) {
		$columns = str_getcsv($line);
		$date = holiday_import_normalize_date(isset($columns[$date_index]) ? $columns[$date_index] : '');
		if ($date === '') {
			throw new Exception('第 '.($line_number + 2).' 列的日期格式不正確。');
		}

		$is_workday = holiday_import_parse_workday(isset($columns[$holiday_index]) ? $columns[$holiday_index] : '');
		if ($is_workday === null) {
			throw new Exception('第 '.($line_number + 2).' 列的「是否放假」值無法辨識。');
		}

		if (isset($calendar[$date])) {
			throw new Exception('第 '.($line_number + 2).' 列的日期重複。');
		}

		$calendar[$date] = array(
			'calendar_date' => $date,
			'calendar_year' => (int)substr($date, 0, 4),
			'is_workday' => $is_workday,
			'weekday_name' => $week_index >= 0 && isset($columns[$week_index]) ? trim($columns[$week_index]) : '',
			'description' => $description_index >= 0 && isset($columns[$description_index]) ? trim($columns[$description_index]) : ''
		);
	}

	$years = array_values(array_unique(array_map(function ($row) {
		return $row['calendar_year'];
	}, $calendar)));
	if (count($years) !== 1) {
		throw new Exception('每次請匯入單一年度的官方行事曆。');
	}

	$year = (int)$years[0];
	$expected_days = (int)(new DateTime($year.'-12-31'))->format('z') + 1;
	if (count($calendar) !== $expected_days) {
		throw new Exception($year.' 年應有 '.$expected_days.' 筆日期，目前讀到 '.count($calendar).' 筆；為避免覆蓋成不完整資料，本次未匯入。');
	}

	ksort($calendar);
	return array($year, array_values($calendar));
}

function holiday_import_create_table($mDB) {
	$mDB->query("CREATE TABLE IF NOT EXISTS holiday_calendar (
		calendar_date DATE NOT NULL,
		calendar_year SMALLINT UNSIGNED NOT NULL,
		is_workday TINYINT(1) NOT NULL DEFAULT 0,
		weekday_name VARCHAR(10) NOT NULL DEFAULT '',
		description TEXT NOT NULL,
		source_file VARCHAR(255) NOT NULL DEFAULT '',
		imported_by VARCHAR(50) NOT NULL DEFAULT '',
		last_modify DATETIME NOT NULL,
		PRIMARY KEY (calendar_date),
		KEY idx_holiday_calendar_year (calendar_year),
		KEY idx_holiday_calendar_workday (calendar_year, is_workday)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

$member_row = getkeyvalue2('memberinfo', 'member', "member_no = '".holiday_import_escape($memberID)."'", 'admin,admin_readonly');
$can_import = $memberID !== '' && (
	$powerkey === 'A' ||
	(isset($member_row['admin'], $member_row['admin_readonly'])
		&& $member_row['admin'] === 'Y' && $member_row['admin_readonly'] !== 'Y')
);

if (empty($_SESSION['holiday_import_token'])) {
	$_SESSION['holiday_import_token'] = bin2hex(random_bytes(24));
}
$csrf_token = $_SESSION['holiday_import_token'];

$message = '';
$message_class = 'alert-info';
$mDB = new MywebDB();
holiday_import_create_table($mDB);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	try {
		if (!$can_import) {
			throw new Exception('您沒有匯入國定假日的權限。');
		}

		$posted_token = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
		if (!hash_equals($csrf_token, $posted_token)) {
			throw new Exception('頁面驗證已失效，請關閉後重新開啟。');
		}

		if (!isset($_FILES['holiday_csv']) || $_FILES['holiday_csv']['error'] !== UPLOAD_ERR_OK) {
			throw new Exception('請選擇要匯入的 CSV 檔案。');
		}
		if (!is_uploaded_file($_FILES['holiday_csv']['tmp_name'])) {
			throw new Exception('無法確認上傳的 CSV 檔案。');
		}
		if ((int)$_FILES['holiday_csv']['size'] > 2 * 1024 * 1024) {
			throw new Exception('CSV 檔案不可超過 2 MB。');
		}

		$extension = strtolower(pathinfo($_FILES['holiday_csv']['name'], PATHINFO_EXTENSION));
		if ($extension !== 'csv') {
			throw new Exception('僅接受 CSV 格式。');
		}

		list($import_year, $calendar_rows) = holiday_import_read_csv($_FILES['holiday_csv']['tmp_name']);
		$source_name = basename(str_replace('\\', '/', $_FILES['holiday_csv']['name']));
		if (strlen($source_name) > 255) {
			throw new Exception('CSV 檔名過長。');
		}
		$source_file = holiday_import_escape($source_name);
		$imported_by = holiday_import_escape($memberID);

		$mDB->query('START TRANSACTION');
		$mDB->query("DELETE FROM holiday_calendar WHERE calendar_year = '$import_year'");

		foreach (array_chunk($calendar_rows, 100) as $chunk) {
			$values = array();
			foreach ($chunk as $row) {
				$calendar_date = holiday_import_escape($row['calendar_date']);
				$calendar_year = (int)$row['calendar_year'];
				$is_workday = (int)$row['is_workday'];
				$weekday_name = holiday_import_escape($row['weekday_name']);
				$description = holiday_import_escape($row['description']);
				$values[] = "('$calendar_date','$calendar_year','$is_workday','$weekday_name','$description','$source_file','$imported_by',NOW())";
			}
			$mDB->query("INSERT INTO holiday_calendar
				(calendar_date, calendar_year, is_workday, weekday_name, description, source_file, imported_by, last_modify)
				VALUES ".implode(',', $values));
		}
		$mDB->query('COMMIT');

		$message = $import_year.' 年辦公日曆已匯入，共 '.count($calendar_rows).' 筆。既有同年度資料已完整更新。';
		$message_class = 'alert-success';
	} catch (Exception $e) {
		$mDB->query('ROLLBACK');
		$message = $e->getMessage();
		$message_class = 'alert-danger';
	}
}

$mDB->query("SELECT calendar_year,
	COUNT(*) AS total_days,
	SUM(CASE WHEN is_workday = 0 THEN 1 ELSE 0 END) AS holiday_days,
	MAX(last_modify) AS last_modify
	FROM holiday_calendar
	GROUP BY calendar_year
	ORDER BY calendar_year DESC");

$summary_rows = '';
while ($row = $mDB->fetchRow(2)) {
	$year = htmlspecialchars((string)$row['calendar_year'], ENT_QUOTES, 'UTF-8');
	$total_days = htmlspecialchars((string)$row['total_days'], ENT_QUOTES, 'UTF-8');
	$holiday_days = htmlspecialchars((string)$row['holiday_days'], ENT_QUOTES, 'UTF-8');
	$last_modify = htmlspecialchars((string)$row['last_modify'], ENT_QUOTES, 'UTF-8');
	$summary_rows .= "<tr><td>$year</td><td>$total_days</td><td>$holiday_days</td><td>$last_modify</td></tr>";
}
$mDB->remove();

if ($summary_rows === '') {
	$summary_rows = '<tr><td colspan="4" class="text-center text-muted">尚未匯入任何年度資料</td></tr>';
}

$message_html = '';
if ($message !== '') {
	$message_html = '<div class="alert '.$message_class.'">'.htmlspecialchars($message, ENT_QUOTES, 'UTF-8').'</div>';
}

$disabled = $can_import ? '' : 'disabled';
$permission_notice = $can_import ? '' : '<div class="alert alert-warning">目前帳號只有檢視權限，無法執行匯入。</div>';
$mess_title = isset($title) ? $title : '匯入國定假日';

$show_center=<<<EOT
<style>
.card_full { width:100vw; min-height:100vh; }
#info_container { width:100%; max-width:900px; margin:0 auto; }
.import-panel { max-width:760px; margin:0 auto; }
.import-note { line-height:1.8; }
</style>
<div class="card card_full">
	<div class="card-header text-bg-info">
		<div class="size14 weight float-start mt-1">$mess_title</div>
		<div class="float-end">
			<button class="btn btn-danger btn-sm px-3" type="button" onclick="parent.$.fancybox.close();"><i class="bi bi-power"></i>&nbsp;關閉</button>
		</div>
	</div>
	<div class="card-body">
		<div id="info_container">
			<div class="import-panel">
				$message_html
				$permission_notice
				<div class="alert alert-light border import-note">
					<div class="weight mb-1">匯入說明</div>
					<div>CSV 下載來源：<a href="https://data.gov.tw/dataset/14718" target="_blank" rel="noopener noreferrer" style="color:#0d6efd;">https://data.gov.tw/dataset/14718</a>（請選擇所需年度的「中華民國政府行政機關辦公日曆表」CSV，勿使用 Google 行事曆專用版本）。</div>
					<div>系統接受 UTF-8、Big5／CP950，並確認全年 365 或 366 筆資料完整後才會更新。</div>
					<div>重新匯入同一年度時，會完整取代該年度舊資料。</div>
				</div>
				<form method="post" enctype="multipart/form-data">
					<input type="hidden" name="csrf_token" value="$csrf_token">
					<div class="mb-3">
						<label class="form-label weight" for="holiday_csv">年度辦公日曆 CSV</label>
						<input class="form-control" type="file" id="holiday_csv" name="holiday_csv" accept=".csv,text/csv" $disabled>
					</div>
					<button class="btn btn-primary px-4" type="submit" $disabled><i class="bi bi-upload"></i>&nbsp;開始匯入</button>
				</form>
				<hr class="my-4">
				<div class="weight mb-2">已匯入年度</div>
				<div class="table-responsive">
					<table class="table table-sm table-striped table-bordered align-middle">
						<thead><tr><th>年度</th><th>總天數</th><th>放假天數</th><th>最後匯入時間</th></tr></thead>
						<tbody>$summary_rows</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
EOT;
?>
