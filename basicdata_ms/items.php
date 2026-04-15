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
				<th scope="col" class="text-start text-nowrap" style="width:70%;">項目名稱</th>
				<th scope="col" class="text-center text-nowrap" style="width:15%;">天數</th>
				<th scope="col" class="text-center text-nowrap" style="width:15%;">請款條件</th>
				<th scope="col" class="text-center text-nowrap" style="width:15%;">排序</th>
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
			"ajaxSource": "/smarty/templates/$site_db/$templates/sub_modal/project/func07/basicdata_ms/server_items.php?site_db=$site_db&pro_id=$pro_id",
			"language": {
						"sUrl": "$dataTable_de"
					},
			"fnRowCallback": function( nRow, aData, iDisplayIndex ) { 
			
				
				var mdel = "myDel("+aData[0]+",'$pro_id');";

				var medit = "openfancybox_edit('/?ch=edit&auto_seq="+aData[0]+"&fm=$fm',400,250,false);";

				if ('$cando'=="Y") {

					if (aData[4] == "N") {
						var mstring = '<div class="inline size14 me-2"><a href="javascript:void(0);" onclick="'+medit+'" title="修改" class="mb-1">'+aData[1]+'</a></div>'
							+'<div class="inline"><a role="button" class="btn btn-light btn-sm py-0 px-1" href="javascript:void(0);" onclick="'+mdel+'" title="刪除"><i class="bi bi-x"></i></a></div>';
					} else {
						var mstring = '<div class="inline size14 me-2">'+aData[1]+'</div>';
					}

				} else {

					var mstring = '<div class="inline size14 me-2">'+aData[1]+'</div>';
				}


				$('td:eq(0)', nRow).html( mstring );

				//天數
				var offset_days = "";
				if (aData[5] != null && aData[5] != "")
					offset_days = aData[5];

				$('td:eq(1)', nRow).html( '<div class="d-flex justify-content-center align-items-center text-center size12 weight text-nowrap" style="height:auto;min-height:32px;">'+offset_days+'</div>' );

				// 請款條件
				var input_hint = "";
				if (aData[6] != null && aData[6] != "")
					input_hint = aData[6];

				$('td:eq(2)', nRow).html( '<div class="d-flex justify-content-center align-items-center text-center size12 weight text-nowrap" style="height:auto;min-height:32px;">'+input_hint+'</div>' );
				
				if ('$cando'=="Y") {

					//排序
					var orderby_up = "xajax_orderby("+aData[0]+",'U','$pro_id');";
					var img_orderby_up = '<a role="button" class="btn btn-light btn-sm py-0 px-1 mx-1" href="javascript:void(0);" onclick="'+orderby_up+'"><i class="bi bi-arrow-up-circle"></i></a>';
					var orderby_down = "xajax_orderby("+aData[0]+",'D','$pro_id');";
					var img_orderby_down = '<a role="button" class="btn btn-light btn-sm py-0 px-1 mx-1" href="javascript:void(0);" onclick="'+orderby_down+'"><i class="bi bi-arrow-down-circle"></i></a>';
					
					var orderby = img_orderby_up+'&nbsp;'+aData[2]+'&nbsp;'+img_orderby_down;

				} else {

					var orderby = aData[2];

				}

				$('td:eq(3)', nRow).html( '<p class="text-center text-nowrap">'+orderby+'</p>' );

				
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