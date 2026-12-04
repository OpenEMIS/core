angular
    .module('institutions.comments.svc', ['kd.data.svc', 'kd.session.svc'])
    .service('InstitutionsCommentsSvc', InstitutionsCommentsSvc);

InstitutionsCommentsSvc.$inject = ['$filter', '$q', 'KdDataSvc', 'KdSessionSvc'];

function InstitutionsCommentsSvc($filter, $q, KdDataSvc, KdSessionSvc) {
    const roles = {
        PRINCIPAL: 'PRINCIPAL',
        HOMEROOM_TEACHER: 'HOMEROOM_TEACHER',
        TEACHER: 'TEACHER'
    };

    var models = {
        ReportCardTable: 'ReportCard.ReportCards',
        ReportCardSubjectsTable: 'ReportCard.ReportCardSubjects',
        ReportCardCommentCodesTable: 'ReportCard.ReportCardCommentCodes',
        InstitutionSubjectsTable: 'Institution.InstitutionSubjects',
        InstitutionStudentsReportCardsTable: 'Institution.InstitutionStudentsReportCards',
        InstitutionStudentsReportCardsCommentsTable: 'Institution.InstitutionStudentsReportCardsComments',
        InstitutionClassStudentsTable: 'Institution.InstitutionClassStudents',
        StaffUserTable: 'Institution.StaffUser',
        StaffTable: 'Institution.Staff',
        NonTeacherStaffTable: 'Institution.Staff',
        HomeroomStaffTable: 'Institution.Staff',
    };

    var service = {
        init: init,
        getReportCard: getReportCard,
        getEditPermissions: getEditPermissions,
        getTabs: getTabs,
        getSubjects: getSubjects,
        getCommentCodeOptions: getCommentCodeOptions,
        getCurrentUser: getCurrentUser,
        getColumnDefs: getColumnDefs,
        renderText: renderText,
        renderSelect: renderSelect,
        getRowData: getRowData,
        checkStudentReportCardExists: checkStudentReportCardExists,
        saveSingleRecordData: saveSingleRecordData,
        getPrincipalViewPermissions : getPrincipalViewPermissions,//POCOR-6734
        getHomeroomTeacherViewPermissions : getHomeroomTeacherViewPermissions,//POCOR-6734
        getMySubjectTeacherViewPermissions : getMySubjectTeacherViewPermissions,//POCOR-6734
        getAllSubjectTeacherViewPermissions : getAllSubjectTeacherViewPermissions,//POCOR-6734
        getAllCommentTeacherViewPermissions : getAllCommentTeacherViewPermissions,//POCOR-6800
        getAllCommentTeacherEditPermissions : getAllCommentTeacherEditPermissions,//POCOR-6800
        getCurrentUserRole: getCurrentUserRole,
        getAssessmentPeriodColumns: getAssessmentPeriodColumns // POCOR-9903
    };

    return service;

    function init(baseUrl) {
        KdDataSvc.base(baseUrl);
        KdDataSvc.controllerAction('ReportCardComments');
        KdDataSvc.init(models);
        KdSessionSvc.base(baseUrl);
    };

    function getReportCard(reportCardId) {
        return ReportCardTable
            .get(reportCardId)
            .ajax({
                defer: true
            });
    };

    //POCOR-6734 starts
    function getPrincipalViewPermissions(params, institutionId) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_id: institutionId
        };
        // console.log('PrincipalViewPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            // console.log('getprincipalViewPermissions response svc==>>');
            // console.log(response);
            var permissionData = response;
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('principalViewPermissions', extra)
            .ajax({success: success, defer: true});
    };

    function getHomeroomTeacherViewPermissions(params, academicPeriodId, institutionId, classId) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_class_id: classId,
            institution_id: institutionId,
            academic_period_id: academicPeriodId
        };
        // console.log('HomeroomTeacherViewPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            // console.log('getHomeroomViewPermissions response svc==>>');
            // console.log(response);
            var permissionData = response;
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('homeroomViewPermissions', extra)
            .ajax({success: success, defer: true});
    };

    function getMySubjectTeacherViewPermissions(params,academicPeriodId,institutionId, classId) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_class_id: classId,
            institution_id: institutionId,
            academic_period_id: academicPeriodId
        };
        // console.log('MySubjectTeacherViewPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            // console.log('getMySubjectTeacherViewPermissions response svc==>>');
            // console.log(response);
            var permissionData = response;
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('mySubjectTeacherViewPermissions', extra)
            .ajax({success: success, defer: true});
    };

    function getAllSubjectTeacherViewPermissions(params,institutionId,academic_period_id) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_id: institutionId,
            academic_period_id: academic_period_id,
        };
        // console.log('AllSubjectTeacherViewPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            // console.log('getAllSubjectTeacherViewPermissions response svc==>>');
            // console.log(response);
            var permissionData = response;
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('allSubjectTeacherViewPermissions', extra)
            .ajax({success: success, defer: true});
    };
    //POCOR-6734 ends

    //POCOR-6800:START
    function getAllCommentTeacherViewPermissions(params,institutionId) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_id: institutionId
        };
        // console.log('AllCommentsTeacherViewPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            var permissionData = response
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('allCommentsViewPermissions', extra)
            .ajax({success: success, defer: true});
    };

     //POCOR-6800:START
     function getCurrentUserRole(params, institutionId, staff_id) {
        var extra = {
            staff_id: staff_id,
            institution_id: institutionId,
            super_admin: params.super_admin
        };
        var success = function(response, deferred) {
            var permissionData = response
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('getCurrentUserRole', extra)
            .ajax({success: success, defer: true});
    };

    function getAllCommentTeacherEditPermissions(params,institutionId) {
        var extra = {
            staff_id: params.id,
            is_staff: params.is_staff,
            super_admin: params.super_admin,
            institution_id: institutionId
        };
        // console.log('AllCommentTeacherEditPermissions->extra svc==>>');
        // console.log(extra);

        var success = function(response, deferred) {
            var permissionData = response
            if (angular.isObject(permissionData)) {
                deferred.resolve(permissionData);
            } else {
                deferred.reject('No proper data found regarding to permission.');
            }
        };

        return StaffTable
            .find('allCommentsEditPermissions', extra)
            .ajax({success: success, defer: true});
    };//POCOR-6800:END

    function getEditPermissions(reportCardId, institutionId, classId, currentUserId) {
        var promises = [];

        var nonTeacherPermission = NonTeacherStaffTable
            .select()
            .find('nonTeacherEditPermissions', {
                institution_id: institutionId,
                staff_id: currentUserId
            });
        var principalPermission = StaffTable
            .select()
            .find('principalEditPermissions', {
                institution_id: institutionId,
                staff_id: currentUserId
            });
        var homeroomTeacherPermission = HomeroomStaffTable
            .select()
            .find('homeroomEditPermissions', {
                institution_id: institutionId,
                institution_class_id: classId,
                staff_id: currentUserId
            });

        var teacherPermission = InstitutionSubjectsTable
            .select()
            .find('teacherEditPermissions', {
                report_card_id: reportCardId,
                institution_id: institutionId,
                institution_class_id: classId,
                staff_id: currentUserId
            });
        // promises.push(KdSessionSvc.read('Auth.User.super_admin')); //Need to check why its not getting value from Session Controller
        promises.push(localStorage.getItem("login_user_id"));
        promises.push(principalPermission.ajax({
            defer: true
        }));
        promises.push(homeroomTeacherPermission.ajax({
            defer: true
        }));
        promises.push(teacherPermission.ajax({
            defer: true
        }));
        promises.push(nonTeacherPermission.ajax({
            defer: true
        }));

        return $q.all(promises);
    };

    function getTabs(reportCardId, classId, institutionId, currentUserId, principalCommentsRequired, principalEditCommentsRequired, homeroomTeacherCommentsRequired, homeroomTeacherEditCommentsRequired, teacherCommentsRequired, myteacherPermission, myteacherEditPermission, allCommentsViewRequired, allCommentsEditRequired, allSubjectViewRequired, getCurrentUserRole, isHomeRoomClass) {
        var deferred = $q.defer();
        var tabs = [];

        var isSuperAdmin = {};
        var principalPermission = {};
        var homeroomTeacherPermission = {};
        var teacherPermission = {};
        var nonTeacherPermission = {};
        //POCOR-9959[START] check roles by code, not by array position (role order is not guaranteed)
        var userRoleCodes = angular.isArray(getCurrentUserRole) ? getCurrentUserRole : [];
        var isPrincipalAndHomeroom = userRoleCodes.indexOf('PRINCIPAL') !== -1 && userRoleCodes.indexOf('HOMEROOM_TEACHER') !== -1;
        //POCOR-9959[END]
        this.getEditPermissions(reportCardId, institutionId, classId, currentUserId)
            .then(function(response) {
                // console.log('getEditPermissions svc==>>');
                // console.log(getCurrentUserRole);
                isSuperAdmin = response[0];
                principalPermission = response[1].data;
                homeroomTeacherPermission = response[2].data;
                teacherPermission = response[3].data;
                nonTeacherPermission = response[4].data;

                    //POCOR-8579[START]
                    //Superadmin[START]
                    if(getCurrentUserRole[0] == 'SUPER_ADMIN'){
                        // if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1) || (principalCommentsRequired)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                        if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            tabs.push({
                                tabName: "Principal",
                                type: roles.PRINCIPAL,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                        if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                            editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                            tabs.push({
                                tabName: "Homeroom Teacher",
                                type: roles.HOMEROOM_TEACHER,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                            editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                            tabs.push({
                                tabName: "Homeroom Teacher",
                                type: roles.HOMEROOM_TEACHER,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                    }
                    //Superadmin[END]

                    //Superrole[START]
                    //POCOR-9028 -- if condition updated
                    if(getCurrentUserRole[0] != 'PRINCIPAL' && getCurrentUserRole[0] != 'HOMEROOM_TEACHER'  && getCurrentUserRole[0] != 'SUPER_ADMIN'){
                        if(allCommentsViewRequired == 1 || allCommentsEditRequired == 1){
                            if(allCommentsViewRequired == 1){
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if(allCommentsViewRequired == 1){
                                editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                        else {
                            //POCOR-9028 -- if condition updated
                            if ((allCommentsViewRequired == 1 && principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                                if(principalPermission){
                                    editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                    tabs.push({
                                        tabName: "Principal1",
                                        type: roles.PRINCIPAL,
                                        education_subject_id: 0,
                                        editable: editable
                                    });
                                }
                            }

                            if ((allCommentsViewRequired == 1 && principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                                if(homeroomTeacherPermission){
                                    editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                                    tabs.push({
                                        tabName: "Homeroom Teacher",
                                        type: roles.HOMEROOM_TEACHER,
                                        education_subject_id: 0,
                                        editable: editable
                                    });
                                }
                            }
                        }
                       
                    }
                    //Superrole[START]

                    //Principle Case[START]
                    if((getCurrentUserRole.length == 1 && getCurrentUserRole[0] == 'PRINCIPAL')){
                        //POCOR-8987[START]
                       
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                          
                            if ((principalCommentsRequired == 1)) {    
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {    
                                editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                        else if(principalCommentsRequired == 1){
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            tabs.push({
                                tabName: "Principal",
                                type: roles.PRINCIPAL,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                        //POCOR-8987[END]
                        //commented for POCOR-8987[START]
                        // if(principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1 && allCommentsViewRequired == 1){
                        //     tabs.push({
                        //         tabName: "Homeroom Teacher",
                        //         type: roles.HOMEROOM_TEACHER,
                        //         education_subject_id: 0,
                        //         editable: editable
                        //     });
                        // }
                        //commented for POCOR-8987[end]
                    }
                    //Principle Case[END]

                    //HOMEROOM_TEACHER[START]
                    if((getCurrentUserRole.length == 1 && getCurrentUserRole[0] == 'HOMEROOM_TEACHER')){
                        //POCOR-8987 start
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                            if ((principalCommentsRequired == 1)) {    
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {    
                                editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }

                        if ((homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                            editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                            tabs.push({
                                tabName: "Homeroom Teacher",
                                type: roles.HOMEROOM_TEACHER,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                        //POCOR-8987 end

                        //Commented for POCOR-8987[START]
                        // if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                        //     editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                        //     tabs.push({
                        //         tabName: "Homeroom Teacher",
                        //         type: roles.HOMEROOM_TEACHER,
                        //         education_subject_id: 0,
                        //         editable: editable
                        //     });
                        // }
                        //Commented for POCOR-8987[END]
                    }
                    //HOMEROOM_TEACHER[END]

                    //PRINCIPAL, HOMEROOM_TEACHER[START]
                    if(isPrincipalAndHomeroom){ //POCOR-9959 initially: getCurrentUserRole[0] == 'PRINCIPAL' && getCurrentUserRole[1] == 'HOMEROOM_TEACHER'
                    if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1 && allSubjectViewRequired == 1 && isHomeRoomClass == 1)) { // Ehteram Code
                            // if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1 && principalCommentsRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            // }
                        }else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1 && allSubjectViewRequired == 1 && isHomeRoomClass == 1)) {
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                        }else  if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1 && allSubjectViewRequired == 1 && isHomeRoomClass == 0)) {
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            tabs.push({
                                tabName: "Principal",
                                type: roles.PRINCIPAL,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                        //POCOR-9959[START] the Principal side of this user must work like a Principal-only user:
                        // with All Comments view, Principal and Homeroom Teacher tabs show for every class,
                        // not only for the user's own homeroom class. Duplicate tabs are removed in finally().
                        if (allCommentsViewRequired == 1) {
                            if (principalCommentsRequired == 1) {
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if (homeroomTeacherCommentsRequired == 1) {
                                editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                        //POCOR-9959[END]
                    }
                    //PRINCIPAL, HOMEROOM_TEACHER[END]

                    //HOMEROOM_TEACHER, TEACHER[START]

                    if((getCurrentUserRole[0] == 'HOMEROOM_TEACHER')){
                        //POCOR-8987 start
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                            if ((principalCommentsRequired == 1)) {  
                                editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired  
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {    
                                editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                        //POCOR-8987 end
                        // if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1  && isHomeRoomClass == 1)) { // Ehteram Code//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                        //     editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                        //     tabs.push({
                        //         tabName: "Homeroom Teacher",
                        //         type: roles.HOMEROOM_TEACHER,
                        //         education_subject_id: 0,
                        //         editable: editable
                        //     });
                        // }
                        if ((homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1  && isHomeRoomClass == 1)) { //POCOR-8987 remove principalCommentsRequired = 0 condition
                            editable = (angular.isObject(homeroomTeacherPermission) && homeroomTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && homeroomTeacherEditCommentsRequired == 1) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-8007 add homeroomTeacherEditCommentsRequired
                            tabs.push({
                                tabName: "Homeroom Teacher",
                                type: roles.HOMEROOM_TEACHER,
                                education_subject_id: 0,
                                editable: editable
                            });
                        }
                    }
                    //HOMEROOM_TEACHER, TEACHER[END]

                     //POCOR-8987

                    if((getCurrentUserRole[0] != 'HOMEROOM_TEACHER' && getCurrentUserRole[0] != 'PRINCIPAL' && getCurrentUserRole[0] != 'Superrole' && getCurrentUserRole[0] != 'SUPER_ADMIN' && getCurrentUserRole[0] != 'TEACHER')){
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            if ((principalCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                    }
                    //POCOR-8987
                    if((getCurrentUserRole == null)){
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            if ((principalCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                    }

                    if((getCurrentUserRole.length == 2)){
                        if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                            editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                            if ((principalCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Principal",
                                    type: roles.PRINCIPAL,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                            if ((homeroomTeacherCommentsRequired == 1)) {
                                tabs.push({
                                    tabName: "Homeroom Teacher",
                                    type: roles.HOMEROOM_TEACHER,
                                    education_subject_id: 0,
                                    editable: editable
                                });
                            }
                        }
                    }
                //POCOR-8987 end

                // if((getCurrentUserRole[0] == 'PRINCIPAL' && getCurrentUserRole[1] == 'HOMEROOM_TEACHER')){
                //     if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1 && allSubjectViewRequired == 1)) { // Ehteram Code
                //         // if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1 && principalCommentsRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                //             editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                //             tabs.push({
                //                 tabName: "Principal",
                //                 type: roles.PRINCIPAL,
                //                 education_subject_id: 0,
                //                 editable: editable
                //             });
                //             // tabs.push({
                //             //     tabName: "Homeroom Teacher",
                //             //     type: roles.HOMEROOM_TEACHER,
                //             //     education_subject_id: 0,
                //             //     editable: editable
                //             // });
                //         // }
                //     }
                // }
                // else if((getCurrentUserRole[0] == 'PRINCIPAL' && getCurrentUserRole[1] == 'HOMEROOM_TEACHER')){
                //     if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1 && principalCommentsRequired == 1)) || (allCommentsViewRequired == 1)) {//POCOR-6800 add vm.allCommentsEditRequired //POCOR-6814
                //         editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                //         tabs.push({
                //             tabName: "Principal",
                //             type: roles.PRINCIPAL,
                //             education_subject_id: 0,
                //             editable: editable
                //         });
                //         tabs.push({
                //             tabName: "Homeroom Teacher",
                //             type: roles.HOMEROOM_TEACHER,
                //             education_subject_id: 0,
                //             editable: editable
                //         });
                //     }
                // }
                return getSubjects(reportCardId, classId, principalPermission, nonTeacherPermission);
            }, function(error) {
                console.error(error);
            })
            .then(function(response) {

                //SUPER_ADMIN[START]
                if(getCurrentUserRole[0] == 'SUPER_ADMIN'){
                    if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                    else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 0 && teacherCommentsRequired == 1)) {
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                }
                //SUPER_ADMIN[END]

                //Superrole[START]
                //POCOR-9028 -- if condition updated
                //POCOR-9040 -- if condition updated
                if(getCurrentUserRole[0] != 'PRINCIPAL' && getCurrentUserRole[0] != 'HOMEROOM_TEACHER'  && getCurrentUserRole[0] != 'SUPER_ADMIN' && getCurrentUserRole[0] == 'Teacher' || getCurrentUserRole[0] == 'Superrole'){ // Here && getCurrentUserRole[0] == 'Teacher' and getCurrentUserRole[0] == 'Superrole' is added for the ticket POCOR-9040 the condition may chnage based on requirment
                    if (allCommentsViewRequired == 1 || allCommentsEditRequired == 1) {
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                    else {
                        if ((allCommentsViewRequired == 1  && principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        }else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        } else if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 0 && teacherCommentsRequired == 1)) {
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        }

                    }
                    
                }
                //Superrole[END]

                // if (((allCommentsViewRequired == 1) && (teacherCommentsRequired) && (allSubjectViewRequired == 1)) || ((homeroomTeacherCommentsRequired == 1)  && (allSubjectViewRequired == 1))) { // Anubhav code
                //Principle Case

                //Principle Case[START  ]
                if((getCurrentUserRole.length == 1 && getCurrentUserRole[0] == 'PRINCIPAL')){
                    //POCOR-8987 start
                    // console.log('hi');
                    if (( allCommentsViewRequired == 1 || allCommentsEditRequired == 1)) {
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }

                    //POCOR-8987 end
                    //Commented for POCOR-8987[START]
                    // if (((teacherCommentsRequired) && (allSubjectViewRequired == 1)) || ((homeroomTeacherCommentsRequired == 1)  && (allSubjectViewRequired == 1))) { // Ehteram Code
                    // if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                    //     subjects = response.data;
                    //     if (angular.isObject(subjects) && subjects.length > 0) {
                    //         angular.forEach(subjects, function(subject, key) {
                    //             editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                    //             this.push({
                    //                 tabName: subject.name + " Teacher",
                    //                 type: roles.TEACHER,
                    //                 id: subject.id,
                    //                 education_subject_id: subject.education_subject_id,
                    //                 editable: editable
                    //             });
                    //         }, tabs);
                    //     }
                    // }
                    // if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                    //     subjects = response.data;
                    //     if (angular.isObject(subjects) && subjects.length > 0) {
                    //         angular.forEach(subjects, function(subject, key) {
                    //             editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                    //             this.push({
                    //                 tabName: subject.name + " Teacher",
                    //                 type: roles.TEACHER,
                    //                 id: subject.id,
                    //                 education_subject_id: subject.education_subject_id,
                    //                 editable: editable
                    //             });
                    //         }, tabs);
                    //     }
                    // }
                    // if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 0 && teacherCommentsRequired == 1)) { // Ehteram Code
                    //     subjects = response.data;
                    //     if (angular.isObject(subjects) && subjects.length > 0) {
                    //         angular.forEach(subjects, function(subject, key) {
                    //             editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                    //             this.push({
                    //                 tabName: subject.name + " Teacher",
                    //                 type: roles.TEACHER,
                    //                 id: subject.id,
                    //                 education_subject_id: subject.education_subject_id,
                    //                 editable: editable
                    //             });
                    //         }, tabs);
                    //     }
                    // }
                    //Commented for POCOR-8987[END]
                }
                //Principle Case[END]

                //HomeRoom Teacher[START]
                if(getCurrentUserRole[0] == 'HOMEROOM_TEACHER'){
                    if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }

                    if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }

                    if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 0 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }

                    if(isHomeRoomClass == 0){
                        subjects = response.data;
                        // console.log('subjects svc===>>>>>>>');
                        // console.log(response.data);
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = /*(angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0) ||*/ (allCommentsEditRequired == 1) || (myteacherEditPermission == 1);//POCOR-8007 add myteacherEditPermission
                                if((myteacherPermission == 1) && (teacherCommentsRequired == 0) && currentUserId == subject.staff_id){
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }
                            }, tabs);
                        }
                    }
                }
                //HomeRoom Teacher[END]

                //Teacher Case[START]
                if(getCurrentUserRole[0] == 'TEACHER'){

                        subjects = response.data;
                        // console.log('subjects svc===>>>>>>>');
                        // console.log(response.data);
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = /*(angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0) ||*/ (allCommentsEditRequired == 1) || (myteacherEditPermission == 1);//POCOR-8007 add myteacherEditPermission
                                //commented for POCOR-8987[START]
                                // if((myteacherPermission == 1) && (teacherCommentsRequired == 0) && currentUserId == subject.staff_id){
                                //     this.push({
                                //         tabName: subject.name + " Teacher",
                                //         type: roles.TEACHER,
                                //         id: subject.id,
                                //         education_subject_id: subject.education_subject_id,
                                //         editable: editable
                                //     });
                                // }
                                //commented for POCOR-8987[END]
                                //POCOR-8987 start
                                if(myteacherPermission == 1 && teacherCommentsRequired == 1 && currentUserId == subject.staff_id){
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }
                                //POCOR-8987 end
                            }, tabs);
                    }
                }


                if(getCurrentUserRole[0] == 'TEACHER'){
                    if ((teacherCommentsRequired == 1 && ( allCommentsViewRequired == 1 || allCommentsEditRequired == 1))) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                }

                //Teacher Case[END]

                //PRINCIPAL,HOMEROOM_TEACHER[START]
                if(isPrincipalAndHomeroom){ //POCOR-9959 initially: getCurrentUserRole[0] == 'PRINCIPAL' && getCurrentUserRole[1] == 'HOMEROOM_TEACHER'
                    if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                    if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }

                    if ((principalCommentsRequired == 0 && homeroomTeacherCommentsRequired == 0 && teacherCommentsRequired == 1)) { // Ehteram Code
                        subjects = response.data;
                        if (angular.isObject(subjects) && subjects.length > 0) {
                            angular.forEach(subjects, function(subject, key) {
                                editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                this.push({
                                    tabName: subject.name + " Teacher",
                                    type: roles.TEACHER,
                                    id: subject.id,
                                    education_subject_id: subject.education_subject_id,
                                    editable: editable
                                });
                            }, tabs);
                        }
                    }
                }
                //PRINCIPAL,HOMEROOM_TEACHER[END]

                //POCOR-8987 start
                if((getCurrentUserRole[0] != 'HOMEROOM_TEACHER' && getCurrentUserRole[0] != 'PRINCIPAL' && getCurrentUserRole[0] != 'Superrole' && getCurrentUserRole[0] != 'SUPER_ADMIN' && getCurrentUserRole[0] != 'TEACHER')){
                    if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                        editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                        if ((principalCommentsRequired == 1 && homeroomTeacherCommentsRequired == 1 && teacherCommentsRequired == 1)) {
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        }
                    }
                }
                if((getCurrentUserRole == null)){
                    if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                        editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                        if ((teacherCommentsRequired == 1)) {
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        }
                    }
                }
                if((getCurrentUserRole.length == 2)){
                    if (((allCommentsViewRequired == 1) && (allCommentsEditRequired == 1)) || (allCommentsViewRequired == 1)){
                        editable = (angular.isObject(principalPermission) && principalPermission.length > 0 && principalEditCommentsRequired ==1) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && principalEditCommentsRequired ==1) || (allCommentsEditRequired == 1) || (principalEditCommentsRequired ==1);//POCOR-8007 add principalEditCommentsRequired
                        if ((teacherCommentsRequired == 1)) {
                            subjects = response.data;
                            if (angular.isObject(subjects) && subjects.length > 0) {
                                angular.forEach(subjects, function(subject, key) {
                                    editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                                    this.push({
                                        tabName: subject.name + " Teacher",
                                        type: roles.TEACHER,
                                        id: subject.id,
                                        education_subject_id: subject.education_subject_id,
                                        editable: editable
                                    });
                                }, tabs);
                            }
                        }
                    }
                }
                //POCOR-8987 end

                // if (((teacherCommentsRequired) && (allSubjectViewRequired == 1)) || ((homeroomTeacherCommentsRequired == 1)  && (allSubjectViewRequired == 1))) { // Ehteram Code
                //     subjects = response.data;
                //     if (angular.isObject(subjects) && subjects.length > 0) {
                //         angular.forEach(subjects, function(subject, key) {
                //             editable = (angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id) && (allCommentsEditRequired == 1)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0 && (allCommentsEditRequired == 1)) || (allCommentsEditRequired == 1) || (homeroomTeacherEditCommentsRequired == 1);//POCOR-6800 add allCommentsEditRequired
                //             this.push({
                //                 tabName: subject.name + " Teacher",
                //                 type: roles.TEACHER,
                //                 id: subject.id,
                //                 education_subject_id: subject.education_subject_id,
                //                 editable: editable
                //             });
                //         }, tabs);
                //     }
                // }
                // else if((myteacherPermission == 1) && (teacherCommentsRequired == 0)){//POCOR-6734 starts
                //     subjects = response.data;
                //     console.log('subjects svc===>>>>>>>');
                //     console.log(response.data);
                //     if (angular.isObject(subjects) && subjects.length > 0) {
                //         angular.forEach(subjects, function(subject, key) {
                //             editable = /*(angular.isObject(teacherPermission) && teacherPermission.hasOwnProperty(subject.education_subject_id)) || isSuperAdmin || (angular.isObject(nonTeacherPermission) && nonTeacherPermission.length > 0) ||*/ (allCommentsEditRequired == 1) || (myteacherEditPermission == 1);//POCOR-8007 add myteacherEditPermission
                //             if((myteacherPermission == 1) && (teacherCommentsRequired == 0) && currentUserId == subject.staff_id){
                //                 this.push({
                //                     tabName: subject.name + " Teacher",
                //                     type: roles.TEACHER,
                //                     id: subject.id,
                //                     education_subject_id: subject.education_subject_id,
                //                     editable: editable
                //                 });
                //             }
                //         }, tabs);
                //     }
                // }//POCOR-6734 ends

                //POCOR-8579[END]
            }, function(error) {
                console.error(error);
            })
            .finally(function() {
                //POCOR-9028[START]
                const uniqueTabs = [];
                const seenTabNames = new Set();

                angular.forEach(tabs, function(tab) {
                    if (!seenTabNames.has(tab.tabName)) {
                        seenTabNames.add(tab.tabName);
                        uniqueTabs.push(tab);
                    }
                });

                //POCOR-9028[END]
                if (uniqueTabs.length > 0) {
                    deferred.resolve(uniqueTabs);
                } else {
                    deferred.reject('Report Card Comments are not required');
                }

            });

        return deferred.promise;
    };

    function getSubjects(reportCardId, classId, principalPermission, nonTeacherPermission) {
        return ReportCardSubjectsTable
            .select()
            .find('matchingClassSubjects', {
                report_card_id: reportCardId,
                institution_class_id: classId,
                type: principalPermission.length,
                staffType: nonTeacherPermission.length
            })
            .ajax({
                defer: true
            });
    };

    // POCOR-9903: subject x assessment period pairs of the report card, one mark column each.
    // Always resolves (to [] on failure) so the comments grid still loads without the columns.
    function getAssessmentPeriodColumns(reportCardId) {
        var deferred = $q.defer();
        ReportCardSubjectsTable
            .select()
            .find('assessmentPeriodColumns', {
                report_card_id: reportCardId
            })
            .ajax({
                defer: true
            })
            .then(function(response) {
                var columns = [];
                var records = (angular.isObject(response) && angular.isArray(response.data)) ? response.data : [];
                if (records.length > 0) {
                    angular.forEach(records, function(column) {
                        columns.push({
                            key: column.education_subject_id + '_' + column.assessment_period_id,
                            education_subject_id: column.education_subject_id,
                            subject_name: column.subject_name,
                            assessment_period_name: column.assessment_period_name
                        });
                    });
                }
                deferred.resolve(columns);
            }, function(error) {
                console.error(error);
                deferred.resolve([]);
            });
        return deferred.promise;
    };

    function getCommentCodeOptions() {
        return ReportCardCommentCodesTable
            .select()
            .find('commentCodeOptionsData')
            .ajax({
                defer: true
            });
    };

    // function getCommentCodeOptions() {
    //     return ReportCardCommentCodesTable
    //         .select(['id', 'name'])
    //         .where({
    //             visible: 1
    //         })
    //         .order(['order'])
    //         .ajax({
    //             defer: true
    //         });
    // };

    //POCOR-8567[START] this function is commented becouse KdSessionSvc.read('Auth.User.id') is not working due to version dependencies

    // function getCurrentUser() {
    //     var deferred = $q.defer();
    //     KdSessionSvc.read('Auth.User.id')
    //         .then(function(response) {
    //             // var staffId = response; // need to check why its not getting value from SessionController

    //             var staffId = localStorage.getItem("login_user_id");
    //             return StaffUserTable
    //                 .get(staffId)
    //                 .ajax({
    //                     defer: true
    //                 });

    //         }, function(error) {
    //             console.log(error);
    //             deferred.reject(error);
    //         })
    //         // get staff data
    //         .then(function(response) {
    //             staffData = response.data;
    //             deferred.resolve(staffData);

    //         }, function(error) {
    //             console.log(error);
    //             deferred.reject(error);
    //         });

    //     return deferred.promise;
    // };

    function getCurrentUser() {
        var deferred = $q.defer();

        // Get staffId directly from localStorage
        var staffId = localStorage.getItem("login_user_id");

        if (staffId) {
            StaffUserTable
                .get(staffId)
                .ajax({ defer: true })
                .then(function(response) {
                    var staffData = response.data;
                    deferred.resolve(staffData);
                }, function(error) {
                    console.error(error);
                    deferred.reject(error);
                });
        } else {
            // Handle the case where staffId is not available in localStorage
            var errorMessage = "User ID not found in localStorage.";
            console.error(errorMessage);
            deferred.reject(errorMessage);
        }

        return deferred.promise;
    };
    //POCOR-8567[END]

    function getColumnDefs(action, tab, currentUserName, _comments, commentCodeOptions, _commentTextEditor, assessmentPeriodColumns) {
        var deferred = $q.defer();

        var menuTabs = ["filterMenuTab"];
        var filterParams = {
            cellHeight: 30
        };

        var columnDefs = [];

        columnDefs.push({
            headerName: "OpenEMIS ID",
            field: "openemis_id",
            filterParams: filterParams,
            filter: 'text',
            menuTabs: menuTabs,
            suppressMenu: true,
            cellStyle: {
                lineHeight: '45px'
            },
            minWidth: 110, // POCOR-9903
            maxWidth: 125
        });
        columnDefs.push({
            headerName: "Name",
            field: "name",
            sort: 'asc',
            filterParams: filterParams,
            filter: 'text',
            menuTabs: menuTabs,
            suppressMenu: true,
            cellStyle: {
                lineHeight: '45px'
            },
            minWidth: 150, // POCOR-9903
            maxWidth: 250
        });
        columnDefs.push({
            headerName: "Status",
            field: "student_status",
            filterParams: filterParams,
            filter: 'text',
            menuTabs: menuTabs,
            suppressMenu: true,
            cellStyle: {
                lineHeight: '45px'
            },
            minWidth: 90, // POCOR-9903
            maxWidth: 100
        });
        columnDefs.push({
            headerName: "student id",
            field: "student_id",
            hide: true,
            filterParams: filterParams,
            cellStyle: {
                lineHeight: '45px'
            },
        });

        var allowEdit = action == 'edit';
        var headerIcons = allowEdit ? " <span class='divider'></span>  <i class='fa fa-pencil-square-o fa-lg header-icon'></i>" : '';
        var isSubjectTab = (tab.type == roles.TEACHER) ? true : false;

        var extra = {};

        // POCOR-9903: mark of each subject for each assessment period (read-only).
        // Principal / Homeroom Teacher tabs: every report card subject; Subject tab: that subject only.
        angular.forEach(assessmentPeriodColumns || [], function(column) {
            if (isSubjectTab && column.education_subject_id != tab.education_subject_id) {
                return;
            }
            var markKey = column.key;
            columnDefs.push({
                // Subject tab: period name only (the tab names the subject), as in the updated mockup
                headerName: isSubjectTab ? column.assessment_period_name : column.subject_name + ' ' + column.assessment_period_name,
                headerTooltip: column.subject_name + ' ' + column.assessment_period_name,
                field: 'assessment_period_mark_' + markKey,
                menuTabs: menuTabs,
                suppressMenu: true,
                // already formatted by the server as on the Assessments page:
                // marks "58.00", grades "A - Excellent", durations "3 : 20"
                valueGetter: function(params) {
                    var result = '';
                    if (angular.isDefined(params.data) && angular.isObject(params.data.assessment_period_marks)) {
                        var value = params.data.assessment_period_marks[markKey];
                        if (value !== null && angular.isDefined(value)) {
                            result = String(value);
                        }
                    }
                    return result;
                },
                headerClass: 'assessment-period-mark-header',
                cellStyle: {
                    lineHeight: '45px'
                },
                minWidth: 160 
            });
        });

        if (isSubjectTab) {
            var columnDef = {
                headerName: "Total Mark",
                field: "total_mark",
                menuTabs: menuTabs,
                suppressMenu: true,
                valueGetter: function(params) {
                    var marks = '';
                    if (angular.isDefined(params.data) && angular.isDefined(params.data[params.colDef.field])) {
                        var value = params.data[params.colDef.field];
                        if (!isNaN(parseFloat(value))) {
                            marks = $filter('number')(params.data[params.colDef.field], 2);
                        }
                    }
                    return marks;
                },
                cellStyle: {
                    lineHeight: '45px'
                },
                minWidth: 100, // POCOR-9903
                maxWidth: 140
            };
            columnDefs.push(columnDef);
        }

        // comment code column
        if (isSubjectTab) {
            var selectOptions = {
                0: {
                    id: 0,
                    name: '-- Select --'
                }
            };
            for (var i = 0; i < commentCodeOptions.length; i++) {
                selectOptions[i + 1] = commentCodeOptions[i];
            }

            extra = {
                selectOptions: selectOptions,
                currentUserName: currentUserName,
                editPermission: tab.editable,
                tab: tab
            };
            var columnDef = {
                headerName: "Comment Code" + headerIcons,
                field: "comment_code",
                filterParams: filterParams,
                filter: 'text',
                menuTabs: menuTabs,
                suppressMenu: true,
                cellStyle: {
                    whiteSpace: 'normal !important',
                    overflowY: 'auto',
                    lineHeight: '45px'
                },
                minWidth: 150, // POCOR-9903
                maxWidth: 350
            };
            columnDef = this.renderSelect(allowEdit, columnDef, extra, _comments);
            columnDefs.push(columnDef);
        }

        if (!isSubjectTab) {
            var columnDef = {
                headerName: "Overall Average",
                field: "average_mark",
                menuTabs: menuTabs,
                suppressMenu: true,
                valueGetter: function(params) {
                    var marks = '';
                    if (angular.isDefined(params.data) && angular.isDefined(params.data[params.colDef.field])) {
                        var value = params.data[params.colDef.field];
                        if (!isNaN(parseFloat(value))) {
                            marks = $filter('number')(params.data[params.colDef.field], 2);
                        }
                    }
                    return marks;
                },
                cellStyle: {
                    lineHeight: '45px'
                },
                minWidth: 110, // POCOR-9903
                maxWidth: 140
            };
            columnDefs.push(columnDef);
        }

        // comment column
        extra = {
            editPermission: tab.editable
        };
        var columnDef = {
            headerName: "Comments" + headerIcons,
            field: "comments",
            filterParams: filterParams,
            filter: 'text',
            menuTabs: menuTabs,
            suppressMenu: true,
            cellStyle: {
                whiteSpace: 'normal !important',
                overflowY: 'auto'
            },
            autoHeight: true,
            minWidth: 200, // POCOR-9903: keep the comment box usable beside many mark columns
            cellEditor: _commentTextEditor
        };
        columnDef = this.renderText(allowEdit, columnDef, extra, _comments);
        columnDefs.push(columnDef);

        // modified by column
        if (isSubjectTab) {
            columnDefs.push({
                headerName: "Modified By",
                field: "modified_by",
                filterParams: filterParams,
                filter: 'text',
                menuTabs: menuTabs,
                suppressMenu: true,
                cellStyle: {
                    lineHeight: '45px'
                },
                minWidth: 100,
                maxWidth: 250
            });
        }

        var bodyDir = getComputedStyle(document.body).direction;
        if (bodyDir == 'rtl') {
            columnDefs.reverse();
        }

        deferred.resolve(columnDefs);
        return deferred.promise;
    };

    function renderText(allowEdit, cols, extra, _comments) {
        var editPermission = extra.editPermission;

        cols = angular.merge(cols, {
            filter: 'text'
        });

        if (allowEdit && editPermission) {
            cols = angular.merge(cols, {
                editable: true,
                cellClass: 'oe-cell-highlight',
            });
        }

        return cols;
    };

    function renderSelect(allowEdit, cols, extra, _comments) {
        var options = extra.selectOptions;
        var currentUserName = extra.currentUserName;
        var editPermission = extra.editPermission;

        if (allowEdit && editPermission) {
            cols = angular.merge(cols, {
                cellClass: 'oe-cell-highlight',
                cellRenderer: function(params) {
                    if (angular.isDefined(params.data)) {
                        if (params.value.length == 0) {
                            // set to default select
                            params.value = 0;
                        }

                        var oldValue = params.value;
                        var studentId = params.data.student_id;

                        var eCell = document.createElement('div');
                        eCell.setAttribute("class", "oe-cell-editable oe-select-wrapper");

                        var eSelect = document.createElement("select");

                        var isAnswerValid = false;
                        angular.forEach(options, function(obj, key) {
                            var eOption = document.createElement("option");
                            var labelText = obj.name;
                            eOption.setAttribute("value", obj.id);
                            eOption.innerHTML = labelText;
                            eSelect.appendChild(eOption);
                            if (oldValue == obj.id) {
                                isAnswerValid = true;
                            }
                        });

                        // set selected value only when it is a valid option from gradingOptions list
                        if (isAnswerValid) {
                            eSelect.value = params.value;
                        }

                        eSelect.addEventListener('change', function() {
                            var newValue = eSelect.value;
                            params.data[params.colDef.field] = newValue;

                            // set last modified user name
                            params.data.modified_by = currentUserName;

                            if (angular.isUndefined(_comments[studentId])) {
                                _comments[studentId] = {};
                            }

                            if (angular.isUndefined(_comments[params.data.student_id][params.colDef.field])) {
                                _comments[params.data.student_id][params.colDef.field] = {};
                            }

                            _comments[params.data.student_id][params.colDef.field] = newValue;

                            saveSingleRecordData(params, extra.tab)
                                .then(function(response) {}, function(error) {
                                    console.error(error);
                                });

                            // Important: to refresh the grid after data is modified
                            params.api.redrawRows();
                        });

                        eCell.appendChild(eSelect);

                        return eCell;
                    }
                },
                suppressMenu: true
            });
        } else {
            cols = angular.merge(cols, {
                cellRenderer: function(params) {
                    if (angular.isDefined(params.data)) {
                        var cellValue = '';
                        if (params.value.length != 0 && params.value != 0) {
                            // show option name only when it is a valid option from options list
                            angular.forEach(options, function(obj, key) {
                                if (params.value == obj.id) {
                                    cellValue = options[key]['name'];
                                }
                            });
                        }

                        var eCell = document.createElement('div');
                        var eLabel = document.createTextNode(cellValue);
                        eCell.appendChild(eLabel);

                        return eCell;
                    }
                },
                suppressMenu: true
            });
        }

        return cols;
    };

    function getRowData(academicPeriodId, institutionId, institutionClassId, educationGradeId, reportCardId, commentCodeOptions, tab, limit, page) {
        var success = function(response, deferred) {
            if (angular.isDefined(response.data.error)) {
                deferred.reject(response.data.error);
            } else {
                var reportCardStudents = response.data.data;
                var isSubjectTab = (tab.type == roles.TEACHER) ? true : false;

                if (angular.isObject(reportCardStudents) && reportCardStudents.length > 0) {
                    var studentId = null;
                    var currentStudentId = null;
                    var studentsData = {};
                    var rowData = [];

                    angular.forEach(reportCardStudents, function(reportCardStudent, key) {
                        currentStudentId = parseInt(reportCardStudent.student_id);

                        if (studentId != currentStudentId) {
                            if (studentId != null) {
                                this.push(studentsData);
                            }

                            studentsData = {
                                openemis_id: reportCardStudent._matchingData.Users.openemis_no,
                                name: reportCardStudent._matchingData.Users.name,
                                student_id: reportCardStudent.student_id,
                                student_status: reportCardStudent.student_status.name,
                                comments: '',
                                comment_code: '',
                                modified_by: '',
                                total_mark: '',
                                average_mark: '',
                                assessment_period_marks: angular.isObject(reportCardStudent.assessment_period_marks) ? reportCardStudent.assessment_period_marks : {} // POCOR-9903
                            };

                            if (reportCardStudent.total_mark != null) {
                                studentsData['total_mark'] = reportCardStudent.total_mark;
                            }

                            if (reportCardStudent.average_mark != null) {
                                studentsData['average_mark'] = reportCardStudent.average_mark;
                            }

                            if (reportCardStudent.comments != null) {
                                studentsData['comments'] = reportCardStudent.comments;
                            }

                            if (isSubjectTab) {
                                if (reportCardStudent.comment_code != null) {
                                    studentsData['comment_code'] = reportCardStudent.comment_code;
                                }

                                if (reportCardStudent.Staff.first_name != null && reportCardStudent.Staff.last_name != null) {
                                    var staffName = reportCardStudent.Staff.first_name + ' ' + reportCardStudent.Staff.last_name;
                                    studentsData['modified_by'] = staffName;
                                }
                            }
                            studentId = currentStudentId;
                        }

                    }, rowData);

                    if (studentsData.hasOwnProperty('student_id')) {
                        rowData.push(studentsData);
                    }

                    response.data.data = rowData;
                    deferred.resolve(response);
                } else {
                    deferred.resolve(response);
                }
            }
        };

        return InstitutionClassStudentsTable
            .select()
            .find('reportCardComments', {
                academic_period_id: academicPeriodId,
                institution_id: institutionId,
                institution_class_id: institutionClassId,
                education_grade_id: educationGradeId,
                report_card_id: reportCardId,
                type: tab.type,
                education_subject_id: tab.education_subject_id,
                institution_subject_id: tab.id
            })
            .limit(limit)
            .page(page)
            .ajax({
                success: success,
                defer: true
            });
    };

    function checkStudentReportCardExists(data) {
        return InstitutionStudentsReportCardsTable
            .select()
            .where({
                report_card_id: data.report_card_id,
                student_id: data.student_id,
                institution_id: data.institution_id,
                academic_period_id: data.academic_period_id,
                education_grade_id: data.education_grade_id,
                institution_class_id: data.institution_class_id
            })
            .ajax({
                defer: true
            });
    };

    function saveSingleRecordData(params, tab) {
        var promises = [];
        var isSubjectTab = (tab.type == roles.TEACHER) ? true : false;

        var studentReportCardData = {
            report_card_id: params.context.report_card_id,
            student_id: params.data.student_id,
            institution_id: params.context.institution_id,
            academic_period_id: params.context.academic_period_id,
            education_grade_id: params.context.education_grade_id,
            institution_class_id: params.context.class_id
        };

        if (isSubjectTab) {
            var comments = null;
            var commentCode = null;

            if (params.data.comments.length > 0) {
                comments = params.data.comments;
            }

            if (params.data.comment_code.length > 0 && params.data.comment_code != 0) {
                commentCode = params.data.comment_code;
            }

            var subjectCommentsData = Object.assign({}, studentReportCardData);
            subjectCommentsData["comments"] = comments;
            subjectCommentsData["report_card_comment_code_id"] = commentCode;
            subjectCommentsData["education_subject_id"] = tab.education_subject_id;
            subjectCommentsData["staff_id"] = params.context.current_user_id;

            // check if main student report card record exists
            checkStudentReportCardExists(studentReportCardData)
                .then(function(response) {
                    var studentReportcard = response.data;

                    if (studentReportcard.length == 0) {
                        // save to both tables
                        promises.push(InstitutionStudentsReportCardsTable.save(studentReportCardData));
                        promises.push(InstitutionStudentsReportCardsCommentsTable.save(subjectCommentsData));

                    } else {
                        // save only to comments table
                        promises.push(InstitutionStudentsReportCardsCommentsTable.save(subjectCommentsData));
                    }

                }, function(error) {
                    console.error(error);
                });

        } else {
            if (tab.type == roles.PRINCIPAL) {
                studentReportCardData["principal_comments"] = params.data.comments;
            } else if (tab.type == roles.HOMEROOM_TEACHER) {
                studentReportCardData["homeroom_teacher_comments"] = params.data.comments;
            }

            promises.push(InstitutionStudentsReportCardsTable.save(studentReportCardData));
        }

        return $q.all(promises);
    };
}
