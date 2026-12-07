function init_useractivity_page() {
    initUserActivityPagination();
    $("input#histpage_datebgn").datepicker({
        autoclose: true,
        todayHighlight: true
    });
    $("input#histpage_dateend").datepicker({
        autoclose: true,
        todayHighlight: true
    });
    init_useractivity_management();
}

function init_useractivity_management() {
    $("#historysearchbtn").unbind('click').click(function (){
        search_useractivity();
    });
    $("#historyclearbtn").unbind('click').click(function (){
        $("#histpage_datebgn").val('');
        $("#histpage_dateend").val('');
        $("#histpage_user").val('');
        $(".histpagetop_events").val('');
        search_useractivity();
    });
    $(".btn_actiondetails").unbind('click').click(function (){
        var action = $(this).data('action');
        show_action_details(action);
    });
}

function show_action_details(action) {
    var params = new Array();
    params.push({name: 'activity', value: action});
    var url = '/admin/useractiondetails';
    $("#loader").show();
    $.post(url, params, function (response){
        if (response.errors=='') {
            $("#loader").hide();
            $("#pageModalLabel").empty().html(response.data.title);
            $("#pageModal").find('div.modal-body').empty().html(response.data.content);
            $("#pageModal").find('div.modal-footer').empty(); // .html(response.data.footer);
            $("#pageModal").find('div.modal-dialog').css('width','713px');
            $("#pageModal").modal({backdrop: 'static', keyboard: false, show: true});
        } else {
            show_error(response);
        }
    },'json');
}

function search_useractivity() {
    var params=new Array();
    params.push({name: 'datebgn', value: $("#histpage_datebgn").val()});
    params.push({name: 'dateend', value: $("#histpage_dateend").val()});
    params.push({name: 'user', value: $("#histpage_user").val()});
    params.push({name: 'action', value: $(".histpagetop_events").val()});
    var url='/admin/useractionsearch';
    $("#loader").show();
    $.post(url, params, function (response){
        if (response.errors=='') {
            $("#useractivitytotal").val(response.data.total);
            initUserActivityPagination();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}

function initUserActivityPagination() {
    var num_entries = parseInt($('#useractivitytotal').val());
    var perpage = parseInt($("#useractivityperpage").val());
    if (num_entries < perpage) {
        $(".useractivityPagination").empty();
        pageUserActivityCallback(0);
    } else {
        var curpage = $("#curpage").val();
        // Create content inside pagination element
        $(".useractivityPagination").mypagination(num_entries, {
            current_page: curpage,
            callback: pageUserActivityCallback,
            items_per_page: perpage, // Show only one item per page
            load_first_page: true,
            num_edge_entries : 1,
            num_display_entries : 5,
            prev_text : '<<',
            next_text : '>>'
        });
    }

}

function pageUserActivityCallback(page_index) {
    var params=new Array();
    params.push({name:'offset', value:page_index});
    params.push({name:'limit',value:$("#useractivityperpage").val()});
    params.push({name: 'datebgn', value: $("#histpage_datebgn").val()});
    params.push({name: 'dateend', value: $("#histpage_dateend").val()});
    params.push({name: 'user', value: $("#histpage_user").val()});
    params.push({name: 'action', value: $(".histpagetop_events").val()});
    var url='/admin/useractionsdata';
    $("#loader").show();
    $.post(url,params,function(response){
        if (response.errors=='') {
            $("#histpagetbl_body").empty().html(response.data.content);
            new SimpleBar(document.getElementById('histpagetbl_body'), { autoHide: false });
            leftmenu_alignment();
            $("#loader").hide();
            /* Change view */
            init_useractivity_management();
        } else {
            $("#loader").hide();
            show_error(response);
        }
    },'json');
}