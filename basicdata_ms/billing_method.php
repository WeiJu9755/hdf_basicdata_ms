<?php


//error_reporting(E_ALL); 
//ini_set('display_errors', '1');


require_once '/website/os/Mobile-Detect-2.8.34/Mobile_Detect.php';
$detect = new Mobile_Detect;

if (!($detect->isMobile() && !$detect->isTablet())) {
	$isMobile = 0;
} else {
	$isMobile = 1;
}


@include_once("/website/class/".$site_db."_info_class.php");

/* 使用xajax */
@include_once '/website/xajax/xajax_core/xajax.inc.php';
$xajax = new xajax();
$xajax->registerFunction("DeleteRow");
function DeleteRow($auto_seq,$pro_id){

	$objResponse = new xajaxResponse();
	
	$mDB = "";
	$mDB = new MywebDB();
	
	//刪除此主類別
	$Qry = "delete from billing_method where auto_seq = '$auto_seq'";
	$mDB->query($Qry);
	
	//進行排序作業
	$mDB2 = "";
	$mDB2 = new MywebDB();
	
	$Qry = "select auto_seq from billing_method where pro_id = '$pro_id' order by orderby";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		$i = 0;
		while ($row=$mDB->fetchRow(2)) {
			$i++;
			$auto_seq = $row['auto_seq'];
			$Qry2 = "UPDATE billing_method set orderby = '$i' where auto_seq = '$auto_seq'";
			$mDB2->query($Qry2);
		}
	}
	$mDB2->remove();
	
	$mDB->remove();
	
    $objResponse->script("oTable = $('#db_table').dataTable();oTable.fnDraw(false);");
    $objResponse->script("art.dialog.tips('資料已刪除!',1)");

	return $objResponse;
	
}

$xajax->registerFunction("orderby");
function orderby($auto_seq,$order,$pro_id){

	$objResponse = new xajaxResponse();
	$mDB = "";
	$mDB = new MywebDB();
	//先取得原排序數字
	$orderby = 0;
	$Qry = "select orderby from billing_method where auto_seq = '$auto_seq'";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		$row = $mDB->fetchRow(2);
		$orderby = $row['orderby'];
	}
	if ($order=="U")
		$orderby = $orderby-1.1;
	else
		$orderby = $orderby+1.1;

	$Qry = "update billing_method set orderby = '$orderby' where auto_seq = '$auto_seq'";
	$mDB->query($Qry);
	
	//進行排序作業
	
	$mDB2 = "";
	$mDB2 = new MywebDB();
	
	$Qry = "select auto_seq from billing_method where pro_id = '$pro_id' order by orderby";
	$mDB->query($Qry);
	if ($mDB->rowCount() > 0) {
		$i = 0;
		while ($row=$mDB->fetchRow(2)) {
			$i++;
			$auto_seq = $row['auto_seq'];
			$Qry2 = "UPDATE billing_method set orderby = '$i' where auto_seq = '$auto_seq'";
			$mDB2->query($Qry2);
		}
	}
	$mDB2->remove();
	
	$mDB->remove();
	
    $objResponse->script("oTable = $('#db_table').dataTable();oTable.fnDraw(false);");

	return $objResponse;
	
}


$xajax->processRequest();

$fm = $_GET['fm'];
$pro_id = $_GET['pro_id'];
$mess_title = $_GET['t'];


$dataTable_de = getDataTable_de();
$Prompt = getlang("提示訊息");
$Confirm = getlang("確認");
$Cancel = getlang("取消");


$closebtn = "<button class=\"btn btn-danger float-end m-0\" type=\"button\" onclick=\"parent.$.fancybox.close();\" ><i class=\"bi bi-power\"></i>&nbsp;關閉</button>";

//設定權限
$cando = "N";
if ($powerkey=="A") {
	$cando = "Y";
} else if ($super_admin=="Y") {
	if ($admin_readonly <> "Y") {
		$cando = "Y";
	}
} else if ($super_advanced=="Y") {
	if ($advanced_readonly <> "Y") {
		$cando = "Y";
	}
} else if ($supper_salary=="Y") {
	$cando = "Y";
}

if ($cando=="Y") {

// $show_btn=<<<EOT
// 	<div class="inline"><a role="button" class="btn btn-danger" href="javascript:void(0);" onclick="openfancybox_edit('/?ch=add&pro_id=$pro_id&fm=$fm',400,250,'');"><i class="bi bi-plus-circle"></i>&nbsp;新增項目</a></div>
// EOT;

} else {
$show_modify_btn=<<<EOT
<div class="size14 red m-auto text-center my-2 px-2 py-1 border border-danger" style="width:100px;">唯讀</div>
EOT;
}



$list_view=<<<EOT
<div class="w-100 m-auto p-1 mb-5 bg-white">
	<table class="table table-bordered border-dark w-100" id="db_table">
		<thead class="table-light border-dark">
			<tr style="border-bottom: 1px solid #000;">
				<th scope="col" class="text-start text-nowrap" style="width:70%;">條件項目</th>
				<th scope="col" class="text-start text-nowrap" style="width:70%;">加減方向</th>
				<th scope="col" class="text-start text-nowrap" style="width:70%;">天數</th>
				<th scope="col" class="text-start text-nowrap" style="width:70%;">來源日期</th>
				<th scope="col" class="text-start text-nowrap" style="width:70%;">備用日期</th>
				<th scope="col" class="text-start text-nowrap" style="width:70%;">說明</th>
				
			</tr>
		</thead>
		<tbody class="table-group-divider">
			<tr>
				<td colspan="2" class="dataTables_empty">資料載入中...</td>
			</tr>
		</tbody>
	</table>
</div>
EOT;



$scroll = true;
if (!($detect->isMobile() && !$detect->isTablet())) {
	$scroll = false;
}



$show_center=<<<EOT
<style>

.card_full {
	width:100%;
	height:100vh;
}

#full {
	width: 100%;
	height: 100%;
}

#db_table {
	width: 100% !Important;
	margin: 5px 0 0 0 !Important;
}

</style>

<div class="card card_full">
	<div class="card-header" style="background-color:#EFFFBF;">
		$closebtn
		<div class="inline size14 weight float-start me-3 mt-2">
			$mess_title
		</div>
		<div class="inline float-start">
			$show_btn
		</div>
	</div>
	<div id="full" class="card-body data-overlayscrollbars-initialize">
		$list_view
	</div>
</div>
<script type="text/javascript">
	var oTable;
	$(document).ready(function() {
		$('#db_table').dataTable( {
			"processing": true,
			"serverSide": true,
			"responsive":  {
				details: true
			},//RWD響應式
			"scrollX": '$scroll',
			"paging": true,
			"pageLength": 50,
			"lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
			"pagingType": "full_numbers",  //分页样式： simple,simple_numbers,full,full_numbers
			"searching": true,  //禁用原生搜索
			"ordering": false,
			"ajaxSource": "/smarty/templates/$site_db/$templates/sub_modal/project/func07/basicdata_ms/server_billing_method.php?site_db=$site_db&pro_id=$pro_id",
			"language": {
						"sUrl": "$dataTable_de"
					},
					// 欄位寬度設定
		"columnDefs": [
			{ "width": "25%", "targets": 0 }, // caption
			{ "width": "5%",  "targets": 1 }, // direction
			{ "width": "5%",  "targets": 2 }, // offset_days
			{ "width": "10%", "targets": 3 }, // base_date_label
			{ "width": "17%", "targets": 4 }, // fallback_date_label
			{ "width": "30%", "targets": 5 }  // remark
		],
			"fnRowCallback": function( nRow, aData, iDisplayIndex ) { 
			
				// 條件項目
			var caption = aData[0] || "";

			$('td:eq(0)', nRow).html(
				'<div class="px-2 py-1 size12 weight text-start" ' +
				'style="min-height:32px;white-space:normal;word-break:break-word;">' +
				caption +
				'</div>'
			);

			// 加減方向
			var direction = aData[1] || "";

			$('td:eq(1)', nRow).html(
				'<div class="d-flex justify-content-center align-items-center text-center size12 weight text-nowrap" ' +
				'style="min-height:32px;">' +
				direction +
				'</div>'
			);

			// 天數
			var offset_days = aData[2] || "";

			$('td:eq(2)', nRow).html(
				'<div class="d-flex justify-content-center align-items-center text-center size12 weight text-nowrap" ' +
				'style="min-height:32px;">' +
				offset_days +
				'</div>'
			);

			// 來源日期
			var base_date_label = aData[3] || "";

			$('td:eq(3)', nRow).html(
					'<div class="px-2 py-1 size12 weight text-start" ' +
				'style="min-height:32px;white-space:normal;word-break:break-word;">' +
				base_date_label +
				'</div>'
			);

			// 備用日期
			var fallback_date_label = aData[4] || "";

			$('td:eq(4)', nRow).html(
					'<div class="px-2 py-1 size12 weight text-start" ' +
				'style="min-height:32px;white-space:normal;word-break:break-word;">' +
				fallback_date_label +
				'</div>'
			);

			// 說明
			var remark = aData[5] || "";

			$('td:eq(5)', nRow).html(
				'<div class="px-2 py-1 size12 text-start" ' +
				'style="min-height:32px;white-space:normal;word-break:break-word;line-height:1.5;">' +
				remark +
				'</div>'
			);
				

				
				return nRow;
			}
		});
	
		oTable = $('#db_table').dataTable();
		
	} );
	
var myDel = function(auto_seq,pro_id){			
	/*	
	art.dialog({
		lock: true,
		icon: 'confirm',
		skin: 'default',
		content: '您確定要刪除此筆資料嗎?',
		yesFn: function(){
			xajax_DeleteRow(auto_seq,pro_id);
			return true;
		},
		noFn: function(){
			return true;
		}
	});
	*/
	xajax_DeleteRow(auto_seq,pro_id);
	return true;
};

</script>
EOT;


?>