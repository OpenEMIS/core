angular
    .module('institutions.comments.ctrl', ['utils.svc', 'alert.svc', 'institutions.comments.svc'])
    .controller('InstitutionCommentsCtrl', InstitutionCommentsController);

InstitutionCommentsController.$inject = ['$scope', '$anchorScroll', '$filter', '$q', 'UtilsSvc', 'AlertSvc', 'InstitutionsCommentsSvc'];

function InstitutionCommentsController($scope, $anchorScroll, $filter, $q, UtilsSvc, AlertSvc, InstitutionsCommentsSvc) {
    var vm = this;
    $scope.action = 'view';
    vm.commentCodeOptions = {};
    vm.currentTab = {};
    vm.comments = {};
    vm.currentUserName = null;
    vm.currentUserId = null;
    vm.teacherSearchText = '';
    vm.allTabs = []; // Store all tabs for filtering
    vm.filteredTabs = []; // Store filtered tabs for display

    vm.pageSizeDropdown = null;
    vm.assessmentPeriodColumns = []; // POCOR-9903
    vm.assessmentPeriodColumnsPromise = null; // POCOR-9903

    // Functions
    vm.initGrid = initGrid;
    vm.onChangeSubject = onChangeSubject;
    vm.onChangeColumnDefs = onChangeColumnDefs;
    vm.onEditClick = onEditClick;
    vm.onBackClick = onBackClick;
    vm.addPageSizeDropdown = addPageSizeDropdown;
    vm.filterTeachers = filterTeachers;
    vm.clearTeacherSearch = clearTeacherSearch;

    // Initialisation
    angular.element(document).ready(function() {
        InstitutionsCommentsSvc.init(angular.baseUrl);
        UtilsSvc.isAppendLoader(true);
        // POCOR-9903: subject x assessment period mark columns; never rejects
        vm.assessmentPeriodColumnsPromise = InstitutionsCommentsSvc.getAssessmentPeriodColumns($scope.reportCardId)
            .then(function(columns) {
                vm.assessmentPeriodColumns = columns;
                return columns;
            });
        InstitutionsCommentsSvc.getCommentCodeOptions()// getCommentCodeOptions POCOR-9031 moved to the start
            .then(function(response)
            {
                // console.log('getCommentCodeOptions ctrl==>>>');
                // console.log(response);
                if (typeof response !== 'undefined'){
                    vm.commentCodeOptions = response.data;
                }
            }, function(error)
            {
                // No Comment Codes
                console.error(error);
            });
        InstitutionsCommentsSvc.getReportCard($scope.reportCardId)
        // getReportCard
        .then(function(response)
        {
            var reportCardData = response.data;
            vm.educationGradeId = reportCardData.education_grade_id;
            vm.academicPeriodId = reportCardData.academic_period_id;

            vm.principalCommentsRequired = reportCardData.principal_comments_required;
            vm.homeroomTeacherCommentsRequired = reportCardData.homeroom_teacher_comments_required;
            vm.teacherCommentsRequired = reportCardData.teacher_comments_required;
            vm.allCommentsViewRequired = 0;//POCOR-6800
            vm.allCommentsEditRequired = 0;//POCOR-6800
            vm.principalEditCommentsRequired = 0; //POCOR-8007
            vm.homeroomTeacherEditCommentsRequired = 0; //POCOR-8007
            vm.mySubjectTeacherEditCommentsRequired = 0; //POCOR-8007
            vm.allSubjectViewRequired = 0; //POCOR-8579
            vm.allSubjectEditRequired = 0; //POCOR-8579
            vm.isHomeRoomClass = 0;
            return InstitutionsCommentsSvc.getCurrentUser();
        }, function(error)
        {
            // No Report Card
            console.log(error);
            AlertSvc.warning(vm, error);
        })
        // getCurrentUser
        .then(function(response)
        {
            userData = response;
            // get data of current user
            if (angular.isObject(userData)) {
                vm.currentUserName = userData.first_name + ' ' + userData.last_name;
                vm.currentUserId = userData.id;
            }
            //POCOR-6800 starts
            return InstitutionsCommentsSvc.getAllCommentTeacherViewPermissions(userData, $scope.institutionId);
        }, function(error){
            // No current user
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        // getallCommentViewPermissionData
        .then(function(response)
        {
            allCommentViewPermissionData = response;
            // console.log('allCommentViewPermissionData ctrl==>>>');
            // console.log(allCommentViewPermissionData);
            return InstitutionsCommentsSvc.getAllCommentTeacherEditPermissions(userData, $scope.institutionId);
        }, function(error)
        {
            // No getAllCommentTeacherEditPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        // getPrincipalViewPermissions
        .then(function(response)
        {
            allCommentEditPermissionData = response;
            // console.log('allCommentEditPermissionData ctrl==>>>');
            // console.log(allCommentEditPermissionData);
            $scope.checkEditAction = allCommentEditPermissionData.data.result;
            return InstitutionsCommentsSvc.getPrincipalViewPermissions(userData, $scope.institutionId);
        }, function(error)
        {
            // No getPrincipalViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })//POCOR-6800 ends
        // getPrincipalViewPermissions
        .then(function(response)
        {
            principalPermissionData = response;
            // console.log('principalPermissionData ctrl==>>>');
            // console.log(principalPermissionData);
            //POCOR-8007 starts
            if((allCommentViewPermissionData.data.result == 1) && (vm.principalCommentsRequired == 1)){
                vm.allCommentsViewRequired = 1;
            }
            if(($scope.checkEditAction == 1)  && (vm.principalCommentsRequired == 1)){
                vm.allCommentsEditRequired = $scope.checkEditAction;
            }
            if((principalPermissionData.data.result > 0) && (vm.principalCommentsRequired == 1)){
                if(principalPermissionData.data.viewCount > 0){
                    vm.principalCommentsRequired = 1;
                }
                if(principalPermissionData.data.editCount > 0){
                    vm.principalEditCommentsRequired = 1;
                    //$scope.checkEditAction = 1;
                    $scope.checkPrincipalEditAction = 1;
                }
            }
            //Anubhav Code
            // else if((userData.super_admin != 1) && principalPermissionData.data.result <= 0){
            //     alert('saffas');
            //     vm.principalCommentsRequired = 0;
            //     vm.principalEditCommentsRequired = 0;
            // }
            academicPeriodId = vm.academicPeriodId;
            return InstitutionsCommentsSvc.getHomeroomTeacherViewPermissions(userData, academicPeriodId, $scope.institutionId, $scope.classId);
        }, function(error)
        {
            // No getPrincipalViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        // getHomeroomTeacherViewPermissions
        .then(function(response)
        {
            homeroomTeacherPermissionData = response;
            // console.log('homeroomTeacherPermissionData ctrl==>>>');
            // console.log(homeroomTeacherPermissionData.data);

            if((allCommentViewPermissionData.data.result == 1) && (vm.homeroomTeacherCommentsRequired == 1)){
                vm.allCommentsViewRequired = 1;
            }
            if(($scope.checkEditAction == 1)  && (vm.homeroomTeacherCommentsRequired == 1)){
                vm.allCommentsEditRequired = $scope.checkEditAction;
            }
            if((homeroomTeacherPermissionData.data.result > 0) && (vm.homeroomTeacherCommentsRequired == 1)){
                if(homeroomTeacherPermissionData.data.viewCount > 0){
                    vm.homeroomTeacherCommentsRequired = 1;
                }
                if(homeroomTeacherPermissionData.data.editCount > 0){
                    vm.homeroomTeacherEditCommentsRequired = 1;
                    $scope.checkHomeroomTeacherEditAction = 1;
                }
            }
            if(homeroomTeacherPermissionData.data.result == 4){
                vm.isHomeRoomClass = 1;
                $scope.isHomeRoomClass = 1;
            }
            if(homeroomTeacherPermissionData.data.result == 2){
                vm.isHomeRoomClass = 1;
                $scope.isHomeRoomClass = 1;
            }
            $scope.editable_subject_id = homeroomTeacherPermissionData.data.subject_edit_data.institution_subject_id;
            // else if((userData.super_admin != 1) && homeroomTeacherPermissionData.data.result <= 0){
            //     vm.homeroomTeacherCommentsRequired = 0;
            //     vm.homeroomTeacherEditCommentsRequired = 0;
            // }
            return InstitutionsCommentsSvc.getMySubjectTeacherViewPermissions(userData, academicPeriodId, $scope.institutionId,$scope.classId);
        }, function(error)
        {
            // No getHomeroomTeacherViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        // mySubjectTeacherPermissionData
        .then(function(response)
        {
            mySubjectTeacherPermissionData = response;
            // console.log('MySubjectTeacherPermissionData ctrl==>>>');
            // console.log(mySubjectTeacherPermissionData.data);
            vm.mySubjectTeacherCommentsRequired = 0;
            if((allCommentViewPermissionData.data.result == 1) && (vm.teacherCommentsRequired == 1)){
                vm.allCommentsViewRequired = 1;
            }
            if(($scope.checkEditAction == 1)  && (vm.teacherCommentsRequired == 1)){
                vm.allCommentsEditRequired = $scope.checkEditAction;
            }
            if((mySubjectTeacherPermissionData.data.result > 0) && (vm.teacherCommentsRequired == 1)){
                if(mySubjectTeacherPermissionData.data.viewCount > 0){
                    vm.mySubjectTeacherCommentsRequired = 1;
                    vm.teacherCommentsRequired = (vm.teacherCommentsRequired == 0) ? 0 : 1;
                }
                if(mySubjectTeacherPermissionData.data.editCount > 0){
                    vm.mySubjectTeacherEditCommentsRequired = 1;
                    $scope.checkMyTeacherEditAction = 1;
                }
                if((vm.allCommentsViewRequired == 1) && (vm.allCommentsEditRequired == 1)){
                    vm.teacherCommentsRequired = (vm.teacherCommentsRequired == 0) ? 0 : 1;
                }
                //commented for POCOR-8987[START]
                // else{
                //     vm.teacherCommentsRequired = 0;//for subjectTeacher's subjects show only
                // }
                //commented for POCOR-8987[END]
            }
            // if(homeroomTeacherPermissionData.data.result <= 0){
            //     vm.homeroomTeacherCommentsRequired = 0;
            // }
            vm.allCommentsEditRequired = $scope.checkEditAction;//POCOR-6800
            return InstitutionsCommentsSvc.getAllSubjectTeacherViewPermissions(userData, $scope.institutionId,academicPeriodId);//POCOR-6800 add vm.allCommentsEditRequired
        }, function(error)//POCOR-8007 ends
        {
            // No getAllSubjectTeacherViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        .then(function(response)
        {
            // console.log('getAllSubjectTeacherViewPermissionsOne ctrl==>>>');
            // console.log(response);
            if(response.data.result){
                vm.allSubjectViewRequired = 1;
                // vm.teacherCommentsRequired = 1;//commented for POCOR-8987
            }
            return InstitutionsCommentsSvc.getCurrentUserRole(userData, $scope.institutionId, vm.currentUserId);//POCOR-6800 add vm.allCommentsEditRequired

        }, function(error)//POCOR-8007 ends
        {
            // No getAllSubjectTeacherViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        .then(function(response)
        {
            getCurrentUserRole = response.data;
            // console.log('getCurrentUserRole ctrl==>>>');
            // console.log(getCurrentUserRole);
            if(getCurrentUserRole[0] == 'PRINCIPAL' && getCurrentUserRole[1] == 'HOMEROOM_TEACHER'){
                if(vm.homeroomTeacherCommentsRequired == 0 && vm.principalEditCommentsRequired == 0){
                    $scope.isHomeRoomClass = 0;
                }
            }
            if(getCurrentUserRole[1] == 'PRINCIPAL' && getCurrentUserRole[0] == 'HOMEROOM_TEACHER'){
                if(vm.homeroomTeacherCommentsRequired == 0 && vm.principalEditCommentsRequired == 0){
                    $scope.isHomeRoomClass = 0;
                }
            }
            // console.log('GET TABS==>>> reportCardId = '+ $scope.reportCardId +', classId =  / '+ $scope.classId +', institutionId =  / '+ $scope.institutionId +', currentUserId =  / '+ vm.currentUserId + ', principalCommentsRequired =  / '+ vm.principalCommentsRequired + ', principalEditCommentsRequired =  / '+ vm.principalEditCommentsRequired +', homeroomTeacherCommentsRequired =  / '+ vm.homeroomTeacherCommentsRequired +', homeroomTeacherEditCommentsRequired =  / '+ vm.homeroomTeacherEditCommentsRequired +', teacherCommentsRequired =  / '+ vm.teacherCommentsRequired +', mySubjectTeacherCommentsRequired =  / '+ vm.mySubjectTeacherCommentsRequired +', mySubjectTeacherEditCommentsRequired =  / '+ vm.mySubjectTeacherCommentsRequired + ', allCommentsViewRequired = / '+ vm.allCommentsViewRequired +', allCommentsEditRequired = / '+ vm.allCommentsEditRequired);
            return InstitutionsCommentsSvc.getTabs($scope.reportCardId, $scope.classId, $scope.institutionId, vm.currentUserId, vm.principalCommentsRequired, vm.principalEditCommentsRequired, vm.homeroomTeacherCommentsRequired, vm.homeroomTeacherEditCommentsRequired, vm.teacherCommentsRequired, vm.mySubjectTeacherCommentsRequired, vm.mySubjectTeacherEditCommentsRequired, vm.allCommentsViewRequired, vm.allCommentsEditRequired, vm.allSubjectViewRequired, getCurrentUserRole, vm.isHomeRoomClass);//POCOR-6800 add vm.allCommentsEditRequired

        }, function(error)//POCOR-8007 ends
        {
            // No getAllSubjectTeacherViewPermissions
            console.error(error);
            AlertSvc.warning(vm, error);
        })
        // getTabs
        .then(function(tabs)
        {
            vm.allTabs = tabs;
            vm.filteredTabs = angular.copy(tabs);
            vm.tabs = tabs; // Keep for backward compatibility
            if (angular.isObject(tabs) && tabs.length > 0) {
                var tab = tabs[0];
                vm.initGrid(tab);
            }

        }, function(error)
        {
            // No Tabs
            console.error(error);
            AlertSvc.warning(vm, error);
        })

        .finally(function(){
            UtilsSvc.isAppendLoader(false);
        });
    });

    $scope.$watch('action', function(newValue, oldValue) {
        if (angular.isDefined(newValue) && angular.isDefined(oldValue) && newValue != oldValue) {
            $scope.action = newValue;
            vm.onChangeColumnDefs($scope.action, vm.currentTab);
        }
    });

    function initGrid(tab) {
        vm.gridOptions = {
            context: {
                institution_id: $scope.institutionId,
                class_id: $scope.classId,
                report_card_id: $scope.reportCardId,
                academic_period_id: vm.academicPeriodId,
                education_grade_id: vm.educationGradeId,
                current_user_id: vm.currentUserId
            },
            columnDefs: [],
            rowData: [],
            headerHeight: 64, // POCOR-9903: room for three-line subject/period mark headers
            rowHeight: 60,
            enableColResize: true, // POCOR-9903: users can drag column widths (many mark columns)
            enableSorting: false,
            unSortIcon: true,
            enableFilter: false,
            suppressMenuHide: true,
            suppressMovableColumns: true,
            singleClickEdit: true,
            rowModelType: 'infinite',
            // Removed options - Issues in ag-Grid AG-828
            // suppressCellSelection: true,

            // Added options
            suppressContextMenu: true,
            stopEditingWhenGridLosesFocus: true,
            ensureDomOrder: true,
            pagination: true,
            paginationPageSize: 5,
            maxBlocksInCache: 1,
            cacheBlockSize: 10,
            onGridSizeChanged: function(e) {
                this.api.sizeColumnsToFit();
            },
            onCellValueChanged: function(params) {
                if (params.newValue != params.oldValue) {

                    var newVal = params.newValue;
                    var format = /[ `/'"=%]/;
                    if(format.test(newVal.charAt(0))) {
                        AlertSvc.warning(vm, 'Special character not allow at first character of text');
                        return false
                    } else {
                        AlertSvc.info(vm, 'Student comment will be saved after the comment has been entered.');
                    }

                    if (angular.isUndefined(vm.comments[params.data.student_id])) {
                        vm.comments[params.data.student_id] = {};
                    }

                    if (angular.isUndefined(vm.comments[params.data.student_id][params.colDef.field])) {
                        vm.comments[params.data.student_id][params.colDef.field] = {};
                    }

                    vm.comments[params.data.student_id][params.colDef.field] = params.newValue;

                    // set last modified user name
                    params.data.modified_by = vm.currentUserName;

                    InstitutionsCommentsSvc.saveSingleRecordData(params, vm.currentTab)
                    .then(function(response) {
                    }, function(error) {
                        console.error(error);
                    });

                    // Important: to refresh the grid after data is modified
                    vm.gridOptions.api.redrawRows();
                }
            },
            onGridReady: function() {
                vm.onChangeSubject(tab);
                this.api.sizeColumnsToFit();
                vm.addPageSizeDropdown();
            }
        };
    }

    function onChangeSubject(tab, limit = 10) {
        // console.log(tab.id)
        // console.log($scope.editable_subject_id)
        $scope.subjectIsEditable = 0;
        if(tab.id == $scope.editable_subject_id){
            $scope.subjectIsEditable = 1;
        }
        if (vm.currentTab !== tab) {
            vm.gridOptions.api.paginationSetPageSize(Number(limit));
            if (vm.pageSizeDropdown !== null) vm.pageSizeDropdown.value = 10;
        }

        AlertSvc.reset(vm);
        vm.currentTab = tab;

        if (vm.gridOptions != null) {
            // Always reset columns, but DO NOT use setRowData
            vm.gridOptions.api.setColumnDefs([]);
            // vm.gridOptions.api.setRowData([]); ❌ REMOVE THIS
        }

        vm.onChangeColumnDefs($scope.action, tab);

        var dataSource = {
            pageSize: limit,
            getRows: function (params) {
                var page = parseInt(params.startRow / limit) + 1;

                UtilsSvc.isAppendSpinner(true, 'institution-comment-table');
                InstitutionsCommentsSvc.getRowData(vm.academicPeriodId, $scope.institutionId, $scope.classId, vm.educationGradeId, $scope.reportCardId, vm.commentCodeOptions, tab, limit, page)
                .then(function(response) {
                    var lastRowIndex = response.data.total;

                    if (lastRowIndex > 0) {
                        var rows = response.data.data;
                        params.successCallback(rows, lastRowIndex);
                    } else {
                        // No Students
                        params.failCallback();
                    }
                }, function(error) {
                    console.error(error);
                })
                .finally(function() {
                    UtilsSvc.isAppendSpinner(false, 'institution-comment-table');
                });
            }
        };

        vm.gridOptions.api.setDatasource(dataSource);
    }

    function onChangeColumnDefs(action, tab) {
        var deferred = $q.defer();

        // POCOR-9903: wait for the mark columns so they are part of every tab's column set
        $q.when(vm.assessmentPeriodColumnsPromise)
        .then(function() {
            return InstitutionsCommentsSvc.getColumnDefs(action, tab, vm.currentUserName, vm.comments, vm.commentCodeOptions, CommentTextEditor, vm.assessmentPeriodColumns);
        })
        .then(function(cols)
        {
            if (vm.gridOptions != null) {
                vm.gridOptions.api.setColumnDefs(cols);
                vm.gridOptions.api.sizeColumnsToFit();
            }

            deferred.resolve(cols);
        }, function(error) {
            // No Columns
            console.error(error);
            AlertSvc.warning(vm, error);

            deferred.reject(error);
        });

        return deferred.promise;
    }

    function onEditClick() {
        $scope.action = 'edit';
        AlertSvc.info(vm, 'Student comment will be saved after the comment has been entered.');
    }

    function onBackClick() {
        $scope.action = 'view';
    }


    // function to act as a class
    function CommentTextEditor () {}

    // gets called once before the renderer is used
    CommentTextEditor.prototype.init = function(params) {
        // create the cell
        this.eInput = document.createElement('textarea');
        this.eInput.setAttribute("id", 'comment');
        this.eInput.value = params.value;
    };

    // gets called once when grid ready to insert the element
    CommentTextEditor.prototype.getGui = function() {
        return this.eInput;
    };

    // returns the new value after editing
    CommentTextEditor.prototype.getValue = function() {
        return this.eInput.value;
    };

    // if true, then this editor will appear in a popup
    CommentTextEditor.prototype.isPopup = function() {
        // and we could leave this method out also, false is the default
        return false;
    };

    function addPageSizeDropdown() {
        var wrapper = document.createElement('div');
        wrapper.setAttribute('class', 'display-limit');
        wrapper.setAttribute('style', 'margin: 0');

        var displayLabel = document.createElement('span');
        displayLabel.innerHTML = 'Display';
        displayLabel.setAttribute('style', 'margin: 0');
        wrapper.appendChild(displayLabel);

        var recordLabel = document.createElement('span');
        recordLabel.innerHTML = 'records';

        var dropdown = createDropdownElement();
        wrapper.appendChild(dropdown);

        wrapper.appendChild(recordLabel);

        var paginationBar = document.querySelector('.sg-theme div[ref="south"] .ag-paging-panel');
        paginationBar.appendChild(wrapper);
    }

    function createDropdownElement() {
        var dropdownContainer = document.createElement('div');
        dropdownContainer.setAttribute('class', 'input-select-wrapper');
        dropdownContainer.setAttribute('style', 'margin: 0 5px');

        vm.pageSizeDropdown = document.createElement('select');
        vm.pageSizeDropdown.setAttribute('id', 'page-size');
        vm.pageSizeDropdown.setAttribute('style', 'background-color: #FFFFFF');
        vm.pageSizeDropdown.onchange = onPageSizeChanged;
        var dropdown = document.createElement('select');
        dropdown.setAttribute('id', 'page-size');
        dropdown.setAttribute('style', 'background-color: #FFFFFF');
        dropdown.onchange = onPageSizeChanged;

        //Create and append the options
        for (var i = 10; i <= 20; i += 10) {
            var option = document.createElement("option");
            option.value = i;
            option.text = i;
            vm.pageSizeDropdown.appendChild(option);
        }

        dropdownContainer.appendChild(vm.pageSizeDropdown);
        return dropdownContainer;
    }

    function onPageSizeChanged() {
        var limit = this.value;
        vm.gridOptions.api.gridOptionsWrapper.setProperty('cacheBlockSize', limit);
        vm.gridOptions.api.gridOptionsWrapper.setProperty('paginationPageSize', Number(limit/2));
        vm.gridOptions.api.infinitePageRowModel.resetCache();
        vm.gridOptions.api.paginationSetPageSize(Number(limit));
        vm.count = 0;
        vm.onChangeSubject(vm.currentTab, limit);
        // var value = document.getElementById('page-size').value;
    }

    // Teacher tabs filter function - filters tabs by tabName (POCOR-XXXX: Similar to subject filter in results)
    function filterTeachers() {
        var searchText = vm.teacherSearchText.toLowerCase().trim();

        if (searchText === '') {
            // If search is empty, show all tabs
            vm.filteredTabs = angular.copy(vm.allTabs);
        } else {
            // Filter tabs based on tabName match
            vm.filteredTabs = vm.allTabs.filter(function(tab) {
                return tab.tabName.toLowerCase().indexOf(searchText) !== -1;
            });
        }

        // If the currently selected tab is not in filtered list, select the first available
        if (vm.filteredTabs.length > 0) {
            var currentTabExists = vm.filteredTabs.some(function(tab) {
                return vm.currentTab && tab.id === vm.currentTab.id;
            });

            if (!currentTabExists) {
                var firstTab = vm.filteredTabs[0];
                vm.onChangeSubject(firstTab);
            }
        } else {
            // No tabs match search, clear the grid
            if (vm.gridOptions) {
                vm.gridOptions.api.setRowData([]);
            }
        }
    }

    function clearTeacherSearch() {
        vm.teacherSearchText = '';
        filterTeachers();
    }
}
