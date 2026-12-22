angular
    .module("institution.student.attendances.ctrl", [
        "utils.svc",
        "alert.svc",
        "aggrid.locale.svc",
        "institution.student.attendances.svc",
    ])
    .controller(
        "InstitutionStudentAttendancesCtrl",
        InstitutionStudentAttendancesController
    );

InstitutionStudentAttendancesController.$inject = [
    "$scope",
    "$q",
    "$window",
    "$http",
    "$timeout",
    "UtilsSvc",
    "AlertSvc",
    "AggridLocaleSvc",
    "InstitutionStudentAttendancesSvc",
];

function InstitutionStudentAttendancesController(
    $scope,
    $q,
    $window,
    $http,
    $timeout,
    UtilsSvc,
    AlertSvc,
    AggridLocaleSvc,
    InstitutionStudentAttendancesSvc
) {
    var vm = this;

    vm.action = "view";
    vm.excelUrl = "";

    vm.institutionId;
    vm.schoolClosed = true;
    vm.closedPeriod = false; //POCOR-7787
    vm.absenceTypeOptions = [];
    vm.studentAbsenceReasonOptions = [];
    vm.isMarked = false;

    // Dashboards
    vm.totalStudents = "-";
    vm.presentCount = "-";
    vm.absenceCount = "-";
    vm.lateCount = "-";

    vm.allAttendances = "-";
    vm.allPresentCount = "-";
    vm.allAbsenceCount = "-";
    vm.allLateCount = "-";
    vm.exportexcel = "";
    vm.excelExportAUrl = "";

    // Options
    vm.academicPeriodOptions = [];
    vm.selectedAcademicPeriod = "";

    vm.attendanceByOptions = []; //POCOR-8874
    vm.selectedAttendanceBy = "-1"; //POCOR-9422
    vm.isMarkableAttendance = false; //POCOR-8874

    vm.weekListOptions = [];
    vm.selectedWeek = "";
    vm.selectedWeekStartDate = "";
    vm.selectedWeekEndDate = "";

    vm.dayListOptions = [];
    vm.selectedDay = "";

    vm.classListOptions = [];
    vm.subjectListOptions = [];
    vm.selectedClass = "";

    vm.educationGradeListOptions = [];
    vm.selectedEducationGrade = "";
    // Searchable Education Grade combobox: text bound to the input (doubles as the filter
    // term while the panel is open, and shows the current selection's name while closed) and
    // whether the option panel is currently shown.
    vm.educationGradeSearch = "";
    vm.educationGradeDropdownOpen = false;
    // Highlighted row in the open panel (shared by mouse hover and arrow keys, like a native
    // select), the currently filtered rows, and the placeholder shown while the box is
    // cleared for typing.
    vm.educationGradeActiveIndex = -1;
    vm.educationGradeFiltered = [];
    vm.educationGradePlaceholder = "";

    vm.attendancePeriodOptions = [];
    vm.selectedAttendancePeriod = "";

    vm.classStudentList = [];
    vm.isMarkableSubjectAttendance = false;
    vm.noScheduledSaving = false; //POCOR-9617: true while No Scheduled save+render is in progress; changeClass skips render

    vm.superAdmin = 1;
    vm.permissionView = 1;
    vm.permissionEdit = 1;

    // gridOptions
    vm.gridReady = false;
    vm.gridOptions = {
        columnDefs: [],
        rowData: [],
        headerHeight: 38,
        // rowHeight: 125,
        minColWidth: 200,
        enableColResize: true,
        enableSorting: true,
        unSortIcon: true,
        enableFilter: true,
        suppressMenuHide: true,
        suppressMovableColumns: true,
        suppressContextMenu: true,
        stopEditingWhenGridLosesFocus: true,
        ensureDomOrder: true,
        suppressCellSelection: true,
        onGridSizeChanged: function () {
            // POCOR-9572-GH: Removed direct call to sizeColumnsToFit to prevent UI freeze during resizing.
            // Will use a debounced resize instead.
        },
        onGridReady: function () {
            if (angular.isDefined(vm.gridOptions.api)) {
                vm.setGridData();
                vm.setColumnDef();
                // POCOR-9572-GH: Debounce column sizing to prevent UI freeze on rapid resizing.
                var resizeTimeout;
                var debounceResize = function() {
                    clearTimeout(resizeTimeout);
                    resizeTimeout = setTimeout(function() {
                        vm.gridOptions.api.sizeColumnsToFit();
                    }, 200); // Adjust debounce delay as needed (e.g., 200ms)
                };
                // Attach debounced resize to window and grid API resize events
                angular.element($window).on('resize', debounceResize);
                vm.gridOptions.api.addEventListener('columnResized', debounceResize); // For manual column resizing
                vm.gridOptions.api.addEventListener('displayedColumnsChanged', debounceResize); // For column visibility changes

                // POCOR-9572-GH: Listen for bgSplitterResized event and trigger ag-Grid column sizing
                $scope.$on('bgSplitterResized', function() {
                    debounceResize();
                });
            }
        },
        context: {
            scope: $scope,
            mode: vm.action,
            absenceTypes: vm.absenceTypeOptions,
            studentAbsenceReasons: vm.studentAbsenceReasonOptions,
            date: vm.selectedDay,
            schoolClosed: vm.schoolClosed,
            week: vm.selectedWeek,
            period: vm.selectedAttendancePeriod,
            isMarked: vm.isMarked,
            subject_id: vm.selectedSubject,
            education_grade_id: vm.selectedEducationGrade,
            attendance_by: vm.selectedAttendanceBy, //POCOR-8874
        },
        getRowHeight: getRowHeight,
        getRowNodeId: getRowNodeId,

    };

    // ready
    angular.element(document).ready(function () {
        var currentDate = new Date();
        var currentYear = currentDate.getFullYear();
        var currentMonth = currentDate.getMonth() + 1;
        var currentdate = currentDate.getDate();
        // console.log(currentYear + '-' +currentMonth + '-' + currentdate)
        vm.currentDayMonthYear =
            currentYear + "-" + currentMonth + "-" + currentdate;
        InstitutionStudentAttendancesSvc.init(angular.baseUrl, $scope);
        vm.action = "view";
        vm.gridOptions.context.mode = vm.action;

        UtilsSvc.isAppendLoader(true);
        if (vm.institutionId != null) {
            InstitutionStudentAttendancesSvc.getTranslatedText()
                .then(function (isTranslated) {
                    return InstitutionStudentAttendancesSvc.getAbsenceTypeOptions();
                }, vm.error)
                .then(function (absenceTypeOptions) {
                    vm.absenceType = absenceTypeOptions;
                    vm.gridOptions.context.absenceTypes = vm.absenceType;
                    return InstitutionStudentAttendancesSvc.getStudentAbsenceReasonOptions();
                }, vm.error)
                .then(function (studentAbsenceReasonOptions) {
                    vm.studentAbsenceReasonOptions =
                        studentAbsenceReasonOptions;
                    vm.gridOptions.context.studentAbsenceReasons =
                        vm.studentAbsenceReasonOptions;
                    return InstitutionStudentAttendancesSvc.getAcademicPeriodOptions(
                        vm.institutionId
                    );
                }, vm.error)
                .then(function (academicPeriodOptions) {
                    vm.updateAcademicPeriodList(academicPeriodOptions);
                    return InstitutionStudentAttendancesSvc.getWeekListOptions(
                        vm.selectedAcademicPeriod
                    );
                }, vm.error)
                .then(function (weekListOptions) {
                    vm.updateWeekList(weekListOptions);
                    return InstitutionStudentAttendancesSvc.getDayListOptions(
                        vm.selectedAcademicPeriod,
                        vm.selectedWeek,
                        vm.institutionId
                    );
                }, vm.error)
                .then(function (dayListOptions) {
                    vm.updateDayList(dayListOptions);
                    // Education Grade is selected first; the Class list is then filtered by that grade
                    return InstitutionStudentAttendancesSvc.getEducationGradeOptions(
                        vm.institutionId,
                        vm.selectedAcademicPeriod,
                        vm.selectedAttendanceBy
                    );
                }, vm.error)
                .then(function (educationGradeListOptions) {
                    vm.updateEducationGradeList(educationGradeListOptions);
                    return InstitutionStudentAttendancesSvc.getClassOptions(
                        vm.institutionId,
                        vm.selectedAcademicPeriod,
                        vm.selectedEducationGrade,
                        vm.selectedAttendanceBy
                    );
                }, vm.error)
                .then(function (classListOptions) {
                    vm.updateClassList(classListOptions);
                    if (vm.superAdmin == 0) {
                        vm.updateClassRoles(vm.selectedClass);
                    }
                    return InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(
                        vm.institutionId,
                        vm.selectedAcademicPeriod,
                        vm.configClassId(),
                        vm.selectedDay
                    );
                }, vm.error)
                .then(function (attendanceType) {
                    // console.log(
                    //     "attendanceType",
                    //     vm.isMarkableSubjectAttendance
                    // );
                    vm.isMarkableSubjectAttendance = attendanceType;
                    return InstitutionStudentAttendancesSvc.getSubjectOptions(
                        vm.institutionId,
                        vm.selectedClass,
                        vm.selectedAcademicPeriod,
                        vm.selectedDay,
                        vm.selectedEducationGrade
                    );
                }, vm.error)
                .then(function (subjectListOptions) {
                    // console.log("subjectListOptions", subjectListOptions)
                    vm.updateSubjectList(
                        subjectListOptions,
                        vm.isMarkableSubjectAttendance
                    );
                    return InstitutionStudentAttendancesSvc.getPeriodOptions(
                        vm.configClassId(),
                        vm.selectedAcademicPeriod,
                        vm.selectedDay,
                        vm.selectedEducationGrade,
                        vm.selectedWeekStartDate,
                        vm.selectedWeekEndDate
                    ); //POCOR-7183 add params vm.selectedWeekStartDate, vm.selectedWeekEndDate
                }, vm.error)
                .then(function (attendancePeriodOptions) {
                    // console.log("attendancePeriodOptions", attendancePeriodOptions)
                    vm.updateAttendancePeriodList(attendancePeriodOptions);
                    //POCOR-8874 start
                    // return InstitutionStudentAttendancesSvc.getIsMarked(
                    //     vm.getIsMarkedParams()
                    // );
                    return InstitutionStudentAttendancesSvc.isMarkableAttendance(
                        vm.institutionId,
                        vm.selectedAcademicPeriod,
                        vm.configClassId(),
                        vm.selectedDay
                    );
                    //POCOR-8874 end
                }, vm.error)
                //POCOR-8874 start
                .then(function (isMarkable) {
                    vm.isMarkableAttendance = isMarkable; // Store the resolved value
                    var classBefore = vm.selectedClass; // POCOR-9946
                    vm.updateAttendanceByList();
                    // POCOR-9946: the mode has just become Subject and Class "All" was selected by
                    // default - the subject list above was read for the previous class, reload it
                    if (vm.selectedClass !== classBefore) {
                        return InstitutionStudentAttendancesSvc.getSubjectOptions(
                            vm.institutionId,
                            vm.selectedClass,
                            vm.selectedAcademicPeriod,
                            vm.selectedDay,
                            vm.selectedEducationGrade
                        ).then(function (subjectListOptions) {
                            vm.updateSubjectList(subjectListOptions, vm.isMarkableSubjectAttendance);
                            return InstitutionStudentAttendancesSvc.getIsMarked(vm.getIsMarkedParams());
                        });
                    }
                    // console.log(
                    //     "Final isMarkableAttendance:",
                    //     vm.isMarkableAttendance
                    // );

                    return InstitutionStudentAttendancesSvc.getIsMarked(
                        vm.getIsMarkedParams()
                    );
                }, vm.error)
                //POCOR-8874 end
                // .then(function () {
                //     InstitutionStudentAttendancesSvc.isMarkableAttendance(
                //         vm.institutionId,
                //         vm.selectedAcademicPeriod,
                //         vm.selectedClass,
                //         vm.selectedDay
                //     )
                //         .then(function (result) {
                //             vm.isMarkableAttendance = result; // Assign the resolved value
                //             console.log(
                //                 "Final isMarkableAttendance:",
                //                 vm.isMarkableAttendance
                //             );
                //             vm.updateAttendanceByList();
                //         })
                //         .catch(function (error) {
                //             console.error(
                //                 "Error fetching attendance status:",
                //                 error
                //             );
                //         });
                //     // vm.isMarkableAttendance = InstitutionStudentAttendancesSvc.isMarkableAttendance(vm.institutionId,vm.selectedAcademicPeriod,vm.selectedClass,vm.selectedDay);
                // }, vm.error)
                .then(function (isMarked) {
                    // console.log("isMarked", isMarked)
                    vm.updateIsMarked(isMarked);
                    return InstitutionStudentAttendancesSvc.getClassStudent(
                        vm.getClassStudentParams()
                    );
                }, vm.error)
                .then(function (classStudents) {
                    // POCOR-9881: only blank the list when actually in Subject mode with no
                    // subjects to show - vm.isMarkableSubjectAttendance now also reflects
                    // DAY_AND_SUBJECT grades (period+subject both allowed), so without this
                    // the Period-mode student list for such a grade could be wrongly emptied
                    // whenever no subjects happen to be configured yet.
                    if (
                        vm.selectedAttendanceBy == "subject" &&
                        vm.isMarkableSubjectAttendance == true &&
                        vm.subjectListOptions.length == 0
                    ) {
                        classStudents = [];
                    }

                    vm.updateClassStudentList(classStudents);
                }, vm.error)
                .finally(function () {
                    vm.initGrid();
                    UtilsSvc.isAppendLoader(false);
                });
        }
    });

    // POCOR-9946: Attendance By: Subject offers an "All" option in the Class filter - the
    // students of the selected subject, whatever their class. Never offered under Period,
    // which always marks one real class.
    var ALL_CLASSES = "all";

    vm.isAllClasses = function () {
        return vm.selectedClass === ALL_CLASSES;
    };

    // POCOR-9946: the attendance set-up lookups (attendance type, periods per day) need a real
    // class - for "All" use the first real class of the list (the set-up is per grade).
    vm.configClassId = function () {
        if (!vm.isAllClasses()) {
            return vm.selectedClass;
        }
        for (var i = 0; i < vm.classListOptions.length; i++) {
            if (vm.classListOptions[i].id !== ALL_CLASSES) {
                return vm.classListOptions[i].id;
            }
        }
        return "";
    };

    // POCOR-9946: add the "All" option (first, when there is at least one real class) under
    // Subject, and remove it under Period - falling back to the first real class if it was
    // the selected one.
    // selectAll: make "All" the selected class (reporter: "All" is the default Class when
    // attendance is marked by Subject) - only when the class list is reloaded or the mode has
    // just become Subject, so the user can still pick a single class afterwards.
    vm.applyAllClassOption = function (selectAll) {
        var realClasses = vm.classListOptions.filter(function (option) {
            return option.id !== ALL_CLASSES;
        });
        if (vm.selectedAttendanceBy == "subject" && realClasses.length > 0) {
            vm.classListOptions = [{ id: ALL_CLASSES, name: "All" }].concat(realClasses);
            if (selectAll) {
                vm.selectedClass = ALL_CLASSES;
            }
        } else {
            vm.classListOptions = realClasses;
            if (vm.isAllClasses()) {
                vm.selectedClass = realClasses.length > 0 ? realClasses[0].id : "";
            }
        }
    };

    // error
    vm.error = function (error, test) {
        UtilsSvc.isAppendLoader(false);

        // // Детальное логирование
        // console.group("🚨 Ошибка в цепочке changeClass");
        // console.error("Original Error Object:", error);
        // if (test) console.log("Test Context:", test);

        // // Если ошибка null или undefined, пытаемся понять на каком этапе упало
        // if (!error) {
        //     console.warn("Предупреждение: Получена пустая ошибка (null/undefined). Скорее всего, бэкенд вернул пустой результат или сработал пустой reject.");
        // }

        // // Если это объект ошибки от $http
        // if (error && error.data) {
        //     console.error("Backend Message:", error.data.message || "No message provided");
        //     console.error("Backend Status:", error.status);
        // }
        // console.groupEnd();

        return $q.reject(error);
    };

    //POCOR-8874 starts
    // vm.attendanceByOptions = [
    //     { id: "subject", name: "Subject" },
    //     { id: "period", name: "Period" },
    // ];
    // vm.selectedAttendanceBy = vm.attendanceByOptions[0].id; // Default selection

    // vm.gridOptions.context.attendance_by = vm.selectedAttendanceBy;
    // console.log("attendanceByOptions:", vm.attendanceByOptions);
    // keepClass: the user has just picked the class (changeClass) - do not swap it for "All"
    vm.updateAttendanceByList = function (keepClass) {
        var selectAll = !keepClass && vm.selectedAttendanceBy != "subject"; // POCOR-9946
        // console.log("is markable", vm.isMarkableAttendance);
        // console.log("is markable sub", vm.isMarkableSubjectAttendance);


        vm.attendanceByOptions = [
            { id: "-1", name: "Select Attendance by" }, //POCOR-9422
            { id: "subject", name: "Subject" },
            { id: "period", name: "Period" },
        ];

        // POCOR-7538 point 3.4: Period attendance is for the class's homeroom/secondary
        // teachers; the class list marks classes where the user is only a subject teacher
        // with can_mark_period = 0 (absent for admins and Access All Classes = all allowed)
        var canMarkPeriod = true;
        if (vm.isAllClasses()) {
            // POCOR-9946 (code review): the "All" option carries no can_mark_period flag -
            // Period is offered only if at least one real class can be marked by Period
            var realClasses = vm.classListOptions.filter(function (classOption) {
                return classOption.id !== ALL_CLASSES;
            });
            canMarkPeriod = realClasses.length == 0 || realClasses.some(function (classOption) {
                return classOption.can_mark_period === undefined || classOption.can_mark_period != 0;
            });
        } else {
            angular.forEach(vm.classListOptions, function (classOption) {
                if (classOption.id == vm.selectedClass && classOption.can_mark_period !== undefined && classOption.can_mark_period == 0) {
                    canMarkPeriod = false;
                }
            });
        }
        if (!canMarkPeriod) {
            vm.attendanceByOptions = [
                { id: "-1", name: "Select Attendance by" },
                { id: "subject", name: "Subject" },
            ];
            vm.selectedAttendanceBy = "subject";
            vm.gridOptions.context.attendance_by = vm.selectedAttendanceBy;
            vm.applyAllClassOption(selectAll); // POCOR-9946
            return;
        }

        // console.log("already selected",vm.selectedAttendanceBy);
        // POCOR-9881: this runs again every time the class changes (via changeClass()),
        // not just on initial load - only force a specific mode when the newly selected
        // class genuinely supports just one method (mirrors the dropdown's own disabled
        // condition, ng-disabled="... || isMarkableAttendance==true"). Otherwise (free
        // choice - including DAY_AND_SUBJECT, or no mark-type config at all, which is the
        // common case for most classes) preserve whatever the user already explicitly
        // selected, instead of silently resetting it back to Period on every class change.
        if (vm.isMarkableAttendance == true) {
            if (vm.isMarkableSubjectAttendance == true) {
                vm.selectedAttendanceBy = vm.attendanceByOptions[1].id; // Default selection
            } else {
                vm.selectedAttendanceBy = vm.attendanceByOptions[2].id; // Default selection
            }
        } else if (vm.selectedAttendanceBy !== "period" && vm.selectedAttendanceBy !== "subject") {
            vm.selectedAttendanceBy = vm.attendanceByOptions[2].id; // Initial default only
        }
        // console.log("selected attendance by",vm.selectedAttendanceBy);

        vm.gridOptions.context.attendance_by = vm.selectedAttendanceBy;
        vm.applyAllClassOption(selectAll && vm.selectedAttendanceBy == "subject"); // POCOR-9946
        // console.log("attendanceByOptions1:", vm.attendanceByOptions);
    };
    //POCOR- 8874 ends

    // update data
    vm.updateAcademicPeriodList = function (academicPeriodOptions) {
        vm.academicPeriodOptions = academicPeriodOptions;
        if (academicPeriodOptions.length > 0) {
            var selectedAcademicPeriodId = 0;
            for (var i = 0; i < academicPeriodOptions.length; ++i) {
                if (
                    angular.isDefined(
                        academicPeriodOptions[i]["selected"] &&
                            academicPeriodOptions[i]["selected"]
                    )
                ) {
                    selectedAcademicPeriodId = i;
                    break;
                }
            }
            vm.selectedAcademicPeriod =
                academicPeriodOptions[selectedAcademicPeriodId].id;
        }
    };

    vm.updateWeekList = function (weekListOptions) {
        vm.weekListOptions = weekListOptions;
        if (weekListOptions.length > 0) {
            for (var i = 0; i < weekListOptions.length; ++i) {
                if (
                    angular.isDefined(weekListOptions[i]["selected"]) &&
                    weekListOptions[i]["selected"]
                ) {
                    vm.selectedWeek = weekListOptions[i].id;
                    vm.selectedWeekStartDate = weekListOptions[i].start_day;
                    vm.selectedWeekEndDate = weekListOptions[i].end_day;
                    vm.week = vm.selectedWeek;
                    vm.gridOptions.context.week = vm.selectedWeek;
                    break;
                }
            }
        }
    };

    vm.updateDayList = function (dayListOptions) {
        vm.dayListOptions = dayListOptions;
        // console.log(vm.dayListOptions);
        var hasSelected = false;
        if (dayListOptions.length > 0) {
            for (var i = 0; i < dayListOptions.length; ++i) {
                if (
                    angular.isDefined(dayListOptions[i]["selected"]) &&
                    dayListOptions[i]["selected"]
                ) {
                    hasSelected = true;
                    vm.selectedDay = dayListOptions[i].date;
                    // console.log(vm.selectedDay);

                    vm.schoolClosed =
                        angular.isDefined(dayListOptions[i]["closed"]) &&
                        dayListOptions[i]["closed"]
                            ? true
                            : false;
                    vm.gridOptions.context.date = vm.selectedDay;
                    vm.gridOptions.context.schoolClosed = vm.schoolClosed;
                    break;
                }
            }

            if (!hasSelected) {
                vm.selectedDay = dayListOptions[0].date;
                vm.schoolClosed =
                    angular.isDefined(dayListOptions[0]["closed"]) &&
                    dayListOptions[0]["closed"]
                        ? true
                        : false;
                vm.gridOptions.context.date = vm.selectedDay;
                vm.gridOptions.context.schoolClosed = vm.schoolClosed;
            }
        }
    };

    vm.updateClassList = function (classListOptions) {
        vm.classListOptions = classListOptions;
        vm.applyAllClassOption(true); // POCOR-9946: "All" by default in Subject mode
        classListOptions = vm.classListOptions;
        if (classListOptions.length > 0) {
            // Keep the current class if it is still in the list (e.g. a multi-grade class
            // when switching between its grades), otherwise fall back to the first class
            var selected = classListOptions[0];
            for (var i = 0; i < classListOptions.length; i++) {
                if (classListOptions[i].id == vm.selectedClass) {
                    selected = classListOptions[i];
                    break;
                }
            }
            vm.selectedClass = selected.id;
            if (selected.SecurityRoleFunctions) {
                vm.superAdmin = 0;
                vm.permissionView = selected.SecurityRoleFunctions._view;
                vm.permissionEdit = selected.SecurityRoleFunctions._edit;
            }
        } else {
            vm.selectedClass = "";
        }
    };

    vm.updateEducationGradeList = function (educationGradeListOptions) {
        vm.educationGradeListOptions = educationGradeListOptions;
        if (educationGradeListOptions.length > 0) {
            // Keep the current grade if it is still available, otherwise pick the first one
            var selectedGrade = educationGradeListOptions[0];
            for (var i = 0; i < educationGradeListOptions.length; i++) {
                if (educationGradeListOptions[i].id == vm.selectedEducationGrade) {
                    selectedGrade = educationGradeListOptions[i];
                    break;
                }
            }
            vm.selectedEducationGrade = selectedGrade.id;
            vm.educationGradeSearch = selectedGrade.name;
            vm.gridOptions.context.education_grade_id =
                vm.selectedEducationGrade;
        } else {
            vm.selectedEducationGrade = "";
            vm.educationGradeSearch = "";
        }
    };

    // Opens the searchable Education Grade panel and clears the box so the user can type
    // straight away, same as any standard combobox.
    vm.openEducationGradeDropdown = function () {
        if (vm.action === "edit") {
            return;
        }
        if (vm.educationGradeDropdownOpen) {
            return;
        }
        // Keep the current selection visible as the placeholder while the box is empty,
        // the way a native select keeps showing its value when opened.
        vm.educationGradePlaceholder = vm.educationGradeSearch;
        vm.educationGradeSearch = "";
        vm.educationGradeDropdownOpen = true;
        // Open with the current selection highlighted, like a native select.
        vm.resetEducationGradeActive(vm.educationGradeListOptions);
    };

    // Moves the highlight back to the selected grade within the given (filtered) list.
    vm.resetEducationGradeActive = function (list) {
        vm.educationGradeActiveIndex = -1;
        list = list || vm.educationGradeFiltered || [];
        for (var i = 0; i < list.length; i++) {
            if (list[i].id == vm.selectedEducationGrade) {
                vm.educationGradeActiveIndex = i;
                break;
            }
        }
    };

    // Native-select style keyboard support: Up/Down move the highlight, Enter picks it,
    // Escape closes the panel.
    vm.educationGradeKeydown = function (event) {
        var list = vm.educationGradeFiltered || [];
        switch (event.keyCode) {
            case 40: // down
                event.preventDefault();
                if (!vm.educationGradeDropdownOpen) {
                    vm.openEducationGradeDropdown();
                    return;
                }
                if (list.length) {
                    vm.educationGradeActiveIndex = Math.min(vm.educationGradeActiveIndex + 1, list.length - 1);
                    vm.scrollEducationGradeActiveIntoView();
                }
                break;
            case 38: // up
                event.preventDefault();
                if (list.length) {
                    vm.educationGradeActiveIndex = Math.max(vm.educationGradeActiveIndex - 1, 0);
                    vm.scrollEducationGradeActiveIntoView();
                }
                break;
            case 13: // enter
                event.preventDefault();
                if (vm.educationGradeDropdownOpen && list[vm.educationGradeActiveIndex]) {
                    vm.selectEducationGradeOption(list[vm.educationGradeActiveIndex]);
                    event.target.blur();
                }
                break;
            case 27: // escape
                event.preventDefault();
                event.target.blur();
                break;
        }
    };

    vm.educationGradeSearchChanged = function () {
        vm.educationGradeDropdownOpen = true;
        vm.educationGradeActiveIndex = -1;
    };

    vm.scrollEducationGradeActiveIntoView = function () {
        $timeout(function () {
            var el = document.querySelector(".education-grade-options li.active");
            if (el && el.scrollIntoView) {
                el.scrollIntoView({ block: "nearest" });
            }
        });
    };

    // Delayed via $timeout so a mousedown-selection on a list item (see
    // selectEducationGradeOption()) still has a chance to run first - blur fires as soon as
    // focus leaves the input, before that click completes. Restores the box to the current
    // selection's name if the panel is dismissed without picking anything.
    vm.closeEducationGradeDropdown = function () {
        $timeout(function () {
            vm.educationGradeDropdownOpen = false;
            var selected = null;
            for (var i = 0; i < vm.educationGradeListOptions.length; i++) {
                if (vm.educationGradeListOptions[i].id === vm.selectedEducationGrade) {
                    selected = vm.educationGradeListOptions[i];
                    break;
                }
            }
            vm.educationGradeSearch = selected ? selected.name : "";
        }, 200);
    };

    vm.selectEducationGradeOption = function (option) {
        vm.selectedEducationGrade = option.id;
        vm.educationGradeSearch = option.name;
        vm.educationGradeDropdownOpen = false;
        vm.changeEducationGrade();
    };

    /*vm.isMarkableSubjectAttendance = function(selectedClass) {
        return
        {attendanceTypeCode: InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(selectedClass)};
    }*/

    vm.updateSubjectList = function (
        subjectListOptions,
        isMarkableSubjectAttendance
    ) {
        // POCOR-9946: with Class "All" a subject name is one option (id of one of the subjects
        // with that name) - when switching between a class and "All", keep the same subject by
        // its name
        var previousSubject = (angular.isArray(vm.subjectListOptions) ? vm.subjectListOptions : []).find(function (opt) {
            return opt.id == vm.selectedSubject;
        });
        if (previousSubject) {
            var sameName = subjectListOptions.find(function (opt) {
                return opt.name == previousSubject.name;
            });
            if (sameName) {
                vm.selectedSubject = sameName.id;
            }
        }
        vm.subjectListOptions = subjectListOptions;
        //POCOR-9652: preserve current subject if still valid; only fall back to first when gone
        var subjectStillValid = subjectListOptions.some(function (opt) {
            return opt.id == vm.selectedSubject;
        });
        if (vm.isMarkableSubjectAttendance == true) {
            if (subjectListOptions.length > 0) {
                if (!subjectStillValid) {
                    vm.selectedSubject = subjectListOptions[0].id;
                }
                vm.gridOptions.context.subject_id = vm.selectedSubject;
            }
        } else {
            //POCOR-8874 start
            if (subjectListOptions.length > 0) {
                if (!subjectStillValid) {
                    vm.selectedSubject = subjectListOptions[0].id;
                }
            } else {
                vm.selectedSubject = 0;
            }
            //POCOR-8874 end
            vm.gridOptions.context.subject_id = vm.selectedSubject;
        }
    };

    vm.subjectListOptions = function (subjectListOptions) {
        vm.subjectListOptions = subjectListOptions;
        if (subjectListOptions.length > 0) {
            vm.selectedSubject = subjectListOptions[0].id;
        }
    };

    vm.updateAttendancePeriodList = function (attendancePeriodOptions) {
        vm.attendancePeriodOptions = attendancePeriodOptions;
        if (attendancePeriodOptions.length > 0) {
            //POCOR-9652: preserve the currently selected period if it still exists in the list;
            //only fall back to the first period when the selection is gone (e.g. on a different day)
            var currentStillValid = attendancePeriodOptions.some(function (opt) {
                return opt.id == vm.selectedAttendancePeriod;
            });
            if (!currentStillValid) {
                vm.selectedAttendancePeriod = attendancePeriodOptions[0].id;
            }
            // POCOR-7787 start
            var closedPeriod = false;
            for (var i = 0; i < vm.dayListOptions.length; i++) {
                if (vm.dayListOptions[i].date === vm.selectedDay) {
                    //check date
                    if (
                        vm.dayListOptions[i].closed == true &&
                        vm.dayListOptions[i].periods.length != 0
                    ) {
                        for (
                            var j = 0;
                            j < vm.dayListOptions[i].periods.length;
                            j++
                        ) {
                            //   console.log(vm.selectedAttendancePeriod);
                            if (
                                vm.dayListOptions[i].periods[j] ==
                                vm.selectedAttendancePeriod
                            ) {
                                //check period
                                closedPeriod = true;
                                break;
                            }
                        }
                    }
                }
            }
            vm.closedPeriod = closedPeriod;
            // POCOR-7787 end
            vm.gridOptions.context.period = vm.selectedAttendancePeriod;
        }
    };

    vm.updateClassStudentList = function (classStudents) {
        UtilsSvc.isAppendLoader(false);
        vm.classStudents = [];
        vm.classStudentList = classStudents;
    };

    vm.updateIsMarked = function (isMarked) {
        vm.isMarked = isMarked;
        vm.gridOptions.context.isMarked = isMarked;
        // POCOR-9946: with Class "All" isMarked only says some class is marked - each row
        // is then shown by its own class's marker (marked_date)
        vm.gridOptions.context.all_classes = vm.isAllClasses();
    };

    // grid
    vm.initGrid = function () {
        AggridLocaleSvc.getTranslatedGridLocale().then(
            function (localeText) {
                vm.gridOptions.localeText = localeText;
                vm.gridReady = true;
            },
            function (error) {
                vm.gridReady = true;
            }
        );
    };

    function getRowHeight(params) {
        var attendanceType =
            InstitutionStudentAttendancesSvc.getAttendanceTypeList();
        // console.log(params);
        // POCOR-9572: Use flat field structure (no nested objects)
        var code = params.data.absence_type_code;
        // console.log('getRowHeight', code);
        switch (code) {
            case null:
            case attendanceType.PRESENT.code:
                return 60;
                break;
            case attendanceType.UNEXCUSED.code:
            case attendanceType.LATE.code:
                return 80;
                break;
            case attendanceType.EXCUSED.code:
                return 130;
                break;
        }
        return params.data.rowHeight || 130;
    }
    function getRowNodeId(data) {
        return String(data.student_id);
    }

    vm.setGridData = function () {
        if (angular.isDefined(vm.gridOptions.api)) {
            vm.gridOptions.api.setRowData(vm.classStudentList);
            // vm.setRowDatas(vm.classStudentList);
            vm.countStudentData();
        }
    };

    // vm.setRowDatas = function (studentList) {
    //     studentList.forEach(function (dataItem, index) {
    //         if (dataItem.hasOwnProperty("institution_student_absences")) {
    //             if (
    //                 dataItem.institution_student_absences.absence_type_code ==
    //                     null ||
    //                 dataItem.institution_student_absences.absence_type_code ==
    //                     "PRESENT"
    //             ) {
    //                 dataItem.rowHeight = 60;
    //             } else {
    //                 dataItem.rowHeight = 130;
    //             }
    //         } else {
    //             dataItem.rowHeight = 130;
    //         }
    //     });
    //     vm.gridOptions.api.setRowData(studentList);
    // };

    vm.setColumnDef = function (noScheduledClicked) {
        if (!noScheduledClicked) noScheduledClicked = false;
        var columnDefs = [];
        if (vm.selectedDay != -1) {
            columnDefs =
                InstitutionStudentAttendancesSvc.getSingleDayColumnDefs(
                    vm.selectedAttendancePeriod,
                    noScheduledClicked,
                    vm.isAllClasses() // POCOR-9946: show each student's class
                );
        } else {
            columnDefs = InstitutionStudentAttendancesSvc.getAllDayColumnDefs(
                vm.dayListOptions,
                vm.attendancePeriodOptions,
                vm.isAllClasses() // POCOR-9946: show each student's class
            );
        }

        if (angular.isDefined(vm.gridOptions.api)) {
            vm.gridOptions.api.setColumnDefs(columnDefs);
            vm.gridOptions.api.sizeColumnsToFit();
        } else {
            vm.gridOptions.columnDefs = columnDefs;
        }
    };

    // dashboard count
    vm.countStudentData = function () {
        var attendanceType =
            InstitutionStudentAttendancesSvc.getAttendanceTypeList();
        if (vm.selectedDay != -1) {
            // single day
            vm.totalStudents = vm.classStudentList.length;
            if (vm.isMarked) {
                //POCOR-9609: no_scheduled_class day — counts are not meaningful
                if (vm.totalStudents > 0 && vm.classStudentList[0].no_scheduled_class == 1) {
                    vm.presentCount = "-";
                    vm.absenceCount = "-";
                    vm.lateCount = "-";
                    return;
                }
                var presentCount = 0;
                var absenceCount = 0;
                var lateCount = 0;

                if (vm.totalStudents > 0) {
                    angular.forEach(vm.classStudentList, function (obj, key) {
                        // POCOR-9946: Class "All" - skip students whose class is not marked yet
                        if (vm.isAllClasses() && !obj.marked_date) {
                            return;
                        }
                        // POCOR-9572: Use flat field structure (no nested objects)
                        if (
                            angular.isDefined(obj["absence_type_code"])
                        ) {
                            var code = obj["absence_type_code"];

                            switch (code) {
                                case null:
                                case attendanceType.PRESENT.code:
                                    ++presentCount;
                                    break;
                                case attendanceType.LATE.code:
                                    ++presentCount;
                                    ++lateCount;
                                    break;
                                case attendanceType.UNEXCUSED.code:
                                case attendanceType.EXCUSED.code:
                                    ++absenceCount;
                                    break;
                            }
                        }
                    });
                }

                vm.presentCount = presentCount;
                vm.absenceCount = absenceCount;
                vm.lateCount = lateCount;
            } else {
                vm.presentCount = "-";
                vm.absenceCount = "-";
                vm.lateCount = "-";
            }
        } else {
            // all day
            var allAttendances = "-";
            var allPresentCount = "-";
            var allAbsenceCount = "-";
            var allLateCount = "-";

            if (vm.totalStudents > 0) {
                allAttendances = 0;
                allPresentCount = 0;
                allAbsenceCount = 0;
                allLateCount = 0;

                angular.forEach(
                    vm.classStudentList,
                    function (obj, studentKey) {
                        if (
                            angular.isDefined(obj.week_attendance) &&
                            Object.keys(obj.week_attendance).length > 0
                        ) {
                            var weekAttendance = obj.week_attendance;
                            angular.forEach(
                                weekAttendance,
                                function (day, dayKey) {
                                    if (Object.keys(day).length > 0) {
                                        angular.forEach(
                                            day,
                                            function (period, periodKey) {
                                                switch (period) {
                                                    case attendanceType
                                                        .NOTMARKED.code:
                                                        break;
                                                    case attendanceType.PRESENT
                                                        .code:
                                                        ++allAttendances;
                                                        ++allPresentCount;
                                                        break;
                                                    case attendanceType.LATE
                                                        .code:
                                                        ++allAttendances;
                                                        ++allLateCount;
                                                        break;
                                                    case attendanceType
                                                        .UNEXCUSED.code:
                                                    case attendanceType.EXCUSED
                                                        .code:
                                                        ++allAttendances;
                                                        ++allAbsenceCount;
                                                        break;
                                                }
                                            }
                                        );
                                    }
                                }
                            );
                        }
                    }
                );
            }

            vm.allAttendances = allAttendances;
            vm.allPresentCount = allPresentCount;
            vm.allAbsenceCount = allAbsenceCount;
            vm.allLateCount = allLateCount;
        }
    };

    // params
    vm.getClassStudentParams = function () {
        if (vm.selectedAttendanceBy == "period") {
            vm.selectedSubject = 0;
        }
        vm.excelExportAUrl =
            vm.exportexcel +
            "?institution_id=" +
            vm.institutionId +
            "&institution_class_id=" +
            vm.selectedClass +
            "&education_grade_id=" +
            vm.selectedEducationGrade +
            "&academic_period_id=" +
            vm.selectedAcademicPeriod +
            "&day_id=" +
            vm.selectedDay +
            "&attendance_period_id=" +
            vm.selectedAttendancePeriod +
            "&week_start_day=" +
            vm.selectedWeekStartDate +
            "&week_end_day=" +
            vm.selectedWeekEndDate +
            "&subject_id=" +
            vm.selectedSubject +
            "&week_id=" +
            vm.selectedWeek +
            "&attendance_by=" +
            vm.selectedAttendanceBy; //POCOR-8874

        return {
            institution_id: vm.institutionId,
            institution_class_id: vm.selectedClass,
            education_grade_id: vm.selectedEducationGrade,
            academic_period_id: vm.selectedAcademicPeriod,
            day_id: vm.selectedDay,
            attendance_period_id: vm.selectedAttendancePeriod,
            week_start_day: vm.selectedWeekStartDate,
            week_end_day: vm.selectedWeekEndDate,
            week_id: vm.selectedWeek,
            subject_id: vm.selectedSubject,
            attendance_by: vm.selectedAttendanceBy, // POCOR-8874
        };
    };

    vm.getIsMarkedParams = function () {
        return {
            institution_id: vm.institutionId,
            institution_class_id: vm.selectedClass,
            education_grade_id: vm.selectedEducationGrade,
            academic_period_id: vm.selectedAcademicPeriod,
            day_id: vm.selectedDay,
            attendance_period_id: vm.selectedAttendancePeriod,
            subject_id: vm.selectedSubject,
            attendance_by: vm.selectedAttendanceBy, // POCOR-8874
        };
    };

    vm.getPeriodMarkedParams = function () {
        return {
            institution_id: vm.institutionId,
            academic_period_id: vm.selectedAcademicPeriod,
            institution_class_id: vm.selectedClass,
            education_grade_id: vm.selectedEducationGrade,
            day_id: vm.selectedDay,
            attendance_period_id: vm.selectedAttendancePeriod,
            subject_id: vm.selectedSubject,
            attendance_by: vm.selectedAttendanceBy, //POCOR-8874
        };
    };

    // changes
    vm.changeAcademicPeriod = function () {
        //debugger;
        //"var test = "/search?fname="+fname"+"&lname="+lname"
        UtilsSvc.isAppendLoader(true);
        InstitutionStudentAttendancesSvc.getWeekListOptions(
            vm.selectedAcademicPeriod
        )
            .then(function (weekListOptions) {
                vm.updateWeekList(weekListOptions);
                return InstitutionStudentAttendancesSvc.getDayListOptions(
                    vm.selectedAcademicPeriod,
                    vm.selectedWeek,
                    vm.institutionId
                );
            }, vm.error)
            .then(function (dayListOptions) {
                vm.updateDayList(dayListOptions);
                // Education Grade is selected first; the Class list is then filtered by that grade
                return InstitutionStudentAttendancesSvc.getEducationGradeOptions(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.selectedAttendanceBy
                );
            }, vm.error)
            .then(function (educationGradeListOptions) {
                vm.updateEducationGradeList(educationGradeListOptions);
                return InstitutionStudentAttendancesSvc.getClassOptions(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.selectedEducationGrade,
                    vm.selectedAttendanceBy
                );
            }, vm.error)
            .then(function (classListOptions) {
                vm.updateClassList(classListOptions);
                if (vm.superAdmin == 0) {
                    vm.updateClassRoles(vm.selectedClass);
                }
                return InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.configClassId(),
                    vm.selectedDay
                );
            }, vm.error)
            .then(function (attendanceType) {
                vm.isMarkableSubjectAttendance = attendanceType;
                return InstitutionStudentAttendancesSvc.getSubjectOptions(
                    vm.institutionId,
                    vm.selectedClass,
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade
                );
            }, vm.error)
            .then(function (subjectListOptions) {
                vm.updateSubjectList(
                    subjectListOptions,
                    vm.isMarkableSubjectAttendance
                );
                return InstitutionStudentAttendancesSvc.getPeriodOptions(
                    vm.configClassId(),
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade,
                    vm.selectedWeekStartDate,
                    vm.selectedWeekEndDate
                ); //POCOR-7183 add params vm.selectedWeekStartDate, vm.selectedWeekEndDate
            }, vm.error)
            .then(function (attendancePeriodOptions) {
                var markedParams = vm.getIsMarkedParams();
                //console.log('markedParams', markedParams);
                vm.updateAttendancePeriodList(attendancePeriodOptions);
                return InstitutionStudentAttendancesSvc.getIsMarked(
                    vm.getIsMarkedParams()
                );
            }, vm.error)
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    vm.getClassStudentParams()
                );
            }, vm.error)
            .then(function (classStudents) {
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                vm.setGridData();
                vm.setColumnDef();
                UtilsSvc.isAppendLoader(false);
            });
    };

    vm.changeWeek = function () {
        UtilsSvc.isAppendLoader(true);
        var weekObj = vm.weekListOptions.find(
            (obj) => obj.id == vm.selectedWeek
        );
        vm.selectedWeekStartDate = weekObj.start_day;
        vm.selectedWeekEndDate = weekObj.end_day;
        vm.gridOptions.context.week = vm.selectedWeek;
        InstitutionStudentAttendancesSvc.getDayListOptions(
            vm.selectedAcademicPeriod,
            vm.selectedWeek,
            vm.institutionId
        )
            .then(function (dayListOptions) {
                vm.updateDayList(dayListOptions);
                return InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.configClassId(),
                    vm.selectedDay,
                    vm.selectedEducationGrade
                );
            }, vm.error)
            .then(function (attendanceType) {
                vm.isMarkableSubjectAttendance = attendanceType;
                return InstitutionStudentAttendancesSvc.getSubjectOptions(
                    vm.institutionId,
                    vm.selectedClass,
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade
                );
            }, vm.error)
            .then(function (subjectListOptions) {
                vm.updateSubjectList(
                    subjectListOptions,
                    vm.isMarkableSubjectAttendance
                );
                return InstitutionStudentAttendancesSvc.getPeriodOptions(
                    vm.configClassId(),
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade,
                    vm.selectedWeekStartDate,
                    vm.selectedWeekEndDate
                ); //POCOR-7183 add params vm.selectedWeekStartDate, vm.selectedWeekEndDate
            }, vm.error)
            .then(function (attendancePeriodOptions) {
                vm.updateAttendancePeriodList(attendancePeriodOptions);
                return InstitutionStudentAttendancesSvc.getIsMarked(
                    vm.getIsMarkedParams()
                );
            }, vm.error)
            .then(function (isMarked) {
                // console.log("isMarked", isMarked)
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    vm.getClassStudentParams()
                );
            }, vm.error)
            .then(function (classStudents) {
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                vm.setGridData();
                vm.setColumnDef();
                UtilsSvc.isAppendLoader(false);
            });
    };

    vm.changeDay = function () {
        UtilsSvc.isAppendLoader(true);
        var dayObj = vm.dayListOptions.find(
            (obj) => obj.date == vm.selectedDay
        );
        vm.schoolClosed =
            angular.isDefined(dayObj.closed) && dayObj.closed ? true : false;
        vm.gridOptions.context.schoolClosed = vm.schoolClosed;
        vm.gridOptions.context.date = vm.selectedDay;

        var currentDate = new Date();
        var currentYear = currentDate.getFullYear();
        var currentMonth = currentDate.getMonth() + 1;
        var currentdate = currentDate.getDate();
        vm.currentDayMonthYear =
            currentYear + "-" + currentMonth + "-" + currentdate;

        InstitutionStudentAttendancesSvc.getSubjectOptions(
            vm.institutionId,
            vm.selectedClass,
            vm.selectedAcademicPeriod,
            vm.selectedDay,
            vm.selectedEducationGrade
        )

            .then(function (subjectListOptions) {
                vm.updateSubjectList(
                    subjectListOptions,
                    vm.isMarkableSubjectAttendance
                );
                return InstitutionStudentAttendancesSvc.getPeriodOptions(
                    vm.configClassId(),
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade,
                    vm.selectedWeekStartDate,
                    vm.selectedWeekEndDate
                ); //POCOR-7183 add params vm.selectedWeekStartDate, vm.selectedWeekEndDate
            }, vm.error)
            .then(function (attendancePeriodOptions) {
                vm.updateAttendancePeriodList(attendancePeriodOptions);
                return InstitutionStudentAttendancesSvc.getIsMarked(
                    vm.getIsMarkedParams()
                );
            }, vm.error)
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    vm.getClassStudentParams()
                );
            }, vm.error)
            .then(function (classStudents) {
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                UtilsSvc.isAppendLoader(false);
                vm.setGridData();
                vm.setColumnDef();
            });
    };

    // classListReloaded (POCOR-9946): true when called after the class list was reloaded
    // (Grade change), not because the user picked a class
    vm.changeClass = function (classListReloaded) {
        const startTime = performance.now();
        const logStep = (stepName) => {
            // const elapsed = (performance.now() - startTime).toFixed(2);
            // console.log(`⏱ [${stepName}] выполнено за ${elapsed} ms`);
        };

        // console.log("🚀 Начинаю смену класса...");
        UtilsSvc.isAppendLoader(true);

        if (vm.superAdmin == 0) {
            vm.updateClassRoles(vm.selectedClass);
        }

        // Education Grade is chosen before Class, so it is kept as-is here
        InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(
            vm.institutionId,
            vm.selectedAcademicPeriod,
            vm.configClassId(),
            vm.selectedDay
        )
            .then(function (attendanceType) {
                logStep("isMarkableSubjectAttendance"); // Шаг 2
                vm.isMarkableSubjectAttendance = attendanceType;
                return InstitutionStudentAttendancesSvc.isMarkableAttendance(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.configClassId(),
                    vm.selectedDay
                );
            }, vm.error)
            .then(function (isMarkable) {
                logStep("isMarkableAttendance"); // Шаг 3
                vm.isMarkableAttendance = isMarkable;
                // POCOR-9946: keep the class the user picked; after a Grade change (class list
                // reloaded) let "All" be selected if the mode has just become Subject
                vm.updateAttendanceByList(!classListReloaded);

                return InstitutionStudentAttendancesSvc.getSubjectOptions(
                    vm.institutionId,
                    vm.selectedClass,
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade
                );
            }, vm.error)
            .then(function (subjectListOptions) {
                logStep("getSubjectOptions"); // Шаг 4
                vm.updateSubjectList(subjectListOptions, vm.isMarkableSubjectAttendance);
                return InstitutionStudentAttendancesSvc.getPeriodOptions(
                    vm.configClassId(),
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade,
                    vm.selectedWeekStartDate,
                    vm.selectedWeekEndDate
                );
            }, vm.error)
            .then(function (attendancePeriodOptions) {
                logStep("getPeriodOptions"); // Шаг 5
                vm.updateAttendancePeriodList(attendancePeriodOptions);
                return InstitutionStudentAttendancesSvc.getIsMarked(vm.getIsMarkedParams());
            }, vm.error)
            .then(function (isMarked) {
                logStep("getIsMarked"); // Шаг 6
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(vm.getClassStudentParams());
            }, vm.error)
            .then(function (classStudents) {
                logStep("getClassStudent (Data received)"); // Шаг 7
                //POCOR-9617: skip updating student list if No Scheduled save owns the grid right now
                if (vm.noScheduledSaving) return;
                // POCOR-9881: only blank the list when actually in Subject mode (see the
                // matching comment in the init chain above for why).
                if (vm.selectedAttendanceBy == "subject" && vm.isMarkableSubjectAttendance == true && vm.subjectListOptions.length == 0) {
                    classStudents = [];
                }
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                // Замеряем время ДО тяжелых функций рендеринга
                logStep("Before UI Rendering (setGridData/setColumnDef)");

                //POCOR-9617: skip re-render if No Scheduled save owns the grid right now
                if (vm.noScheduledSaving) {
                    UtilsSvc.isAppendLoader(false);
                    return;
                }
                vm.setGridData();
                vm.setColumnDef();
                UtilsSvc.isAppendLoader(false);

                // const endTime = performance.now();
                // const totalDuration = (endTime - startTime).toFixed(2);
                // console.log(`✅ [FINAL] changeClass полностью завершен за ${totalDuration} ms`);
            });
    };

    vm.changeEducationGrade = function () {
        UtilsSvc.isAppendLoader(true);
        vm.gridOptions.context.education_grade_id = vm.selectedEducationGrade;
        InstitutionStudentAttendancesSvc.getClassOptions(
            vm.institutionId,
            vm.selectedAcademicPeriod,
            vm.selectedEducationGrade,
            vm.selectedAttendanceBy
        )
            .then(function (classListOptions) {
                vm.updateClassList(classListOptions);
                UtilsSvc.isAppendLoader(false);
                if (vm.classListOptions.length == 0) {
                    // No class runs this grade - nothing to mark
                    vm.updateClassStudentList([]);
                    vm.setGridData();
                    vm.setColumnDef();
                    return;
                }
                // Reload subjects / periods / students for the (possibly new) class
                vm.changeClass(true);
            }, function (error) {
                UtilsSvc.isAppendLoader(false);
                return vm.error(error);
            });
    };

    vm.changeSubject = function () {
        UtilsSvc.isAppendLoader(true);
        InstitutionStudentAttendancesSvc.getSubjectOptions(
            vm.institutionId,
            vm.selectedClass,
            vm.selectedAcademicPeriod,
            vm.selectedDay,
            vm.selectedEducationGrade
        )
            .then(function (subjectListOptions) {
                vm.gridOptions.context.subject_id = vm.selectedSubject;
                return InstitutionStudentAttendancesSvc.getIsMarked(
                    vm.getIsMarkedParams()
                );
            }, vm.error)
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                var params = vm.getClassStudentParams();
                // console.log(params);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    params
                );
            }, vm.error)
            .then(function (classStudents) {
                // console.log(classStudents);
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                vm.setGridData();
                vm.setColumnDef();
                UtilsSvc.isAppendLoader(false);
            });
    };

    vm.changeAttendancePeriod = function () {
        vm.getClassStudentParams(); // POCOR-9911: refresh export URL immediately with the newly selected period
        vm.gridOptions.context.period = vm.selectedAttendancePeriod;
        //POCOR_7787 start
        var closedPeriod = false;
        vm.gridOptions.context.period = vm.selectedAttendancePeriod;
        for (var i = 0; i < vm.dayListOptions.length; i++) {
            if (vm.dayListOptions[i].date === vm.selectedDay) {
                if (
                    vm.dayListOptions[i].closed == true &&
                    vm.dayListOptions[i].periods.length != 0
                ) {
                    for (
                        var j = 0;
                        j < vm.dayListOptions[i].periods.length;
                        j++
                    ) {
                        if (
                            vm.dayListOptions[i].periods[j] ==
                            vm.selectedAttendancePeriod
                        ) {
                            closedPeriod = true;
                            break;
                        }
                    }
                }
            }
        }
        vm.closedPeriod = closedPeriod;
        //POCOR_7787 end
        UtilsSvc.isAppendLoader(true);
        InstitutionStudentAttendancesSvc.getIsMarked(vm.getIsMarkedParams())
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    vm.getClassStudentParams()
                );
            }, vm.error)
            .then(function (classStudents) {
                vm.updateClassStudentList(classStudents);
                vm.setGridData();
            }, vm.error)
            .finally(function () {
                UtilsSvc.isAppendLoader(false);
            });
    };

    //POCOR-8874 start
    vm.changeAttendanceBy = function () {
        UtilsSvc.isAppendLoader(true);
        // console.log("selected", vm.selectedAttendanceBy);
        vm.gridOptions.context.attendance_by = vm.selectedAttendanceBy;
        if (vm.superAdmin == 0) {
            vm.updateClassRoles(vm.selectedClass);
        }
        InstitutionStudentAttendancesSvc.getEducationGradeOptions(
            vm.institutionId,
            vm.selectedAcademicPeriod,
            vm.selectedAttendanceBy
        )
            .then(function (educationGradeListOptions) {
                vm.updateEducationGradeList(educationGradeListOptions);
                // POCOR-9881: Class list (and whether "All" is offered) depends on the mode
                // just selected - refresh it before anything downstream reads vm.selectedClass.
                return InstitutionStudentAttendancesSvc.getClassOptions(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.selectedEducationGrade,
                    vm.selectedAttendanceBy
                );
            }, vm.error)
            .then(function (classListOptions) {
                vm.updateClassList(classListOptions);
                if (vm.superAdmin == 0) {
                    vm.updateClassRoles(vm.selectedClass);
                }
                // POCOR-9881: no real classes for this mode (eg a subject-only teacher under
                // Period mode, who correctly has zero period-markable classes) - nothing to
                // mark. The per-class lookups below don't all handle an empty class id
                // gracefully (some reject outright on an empty result), so bail out directly
                // here instead, the same way changeEducationGrade() already does for its
                // equivalent "no classes" case, and clear the grid rather than leaving
                // whatever the previously selected mode had loaded.
                if (vm.classListOptions.length == 0) {
                    vm.isMarkableSubjectAttendance = false;
                    vm.isMarkableAttendance = false;
                    vm.subjectListOptions = [];
                    vm.selectedSubject = 0;
                    vm.gridOptions.context.subject_id = vm.selectedSubject;
                    vm.attendancePeriodOptions = [];
                    vm.selectedAttendancePeriod = "";
                    vm.gridOptions.context.period = vm.selectedAttendancePeriod;
                    vm.updateIsMarked(false);
                    vm.updateClassStudentList([]);
                    return $q.reject("POCOR-9881: no classes available for the selected attendance-by mode");
                }
                return InstitutionStudentAttendancesSvc.isMarkableSubjectAttendance(
                    vm.institutionId,
                    vm.selectedAcademicPeriod,
                    vm.configClassId(),
                    vm.selectedDay
                );
            }, vm.error)
            .then(function (attendanceType) {
                vm.isMarkableSubjectAttendance = attendanceType;
                return InstitutionStudentAttendancesSvc.getSubjectOptions(
                    vm.institutionId,
                    vm.selectedClass,
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade
                );
            }, vm.error)
            .then(function (subjectListOptions) {
                vm.updateSubjectList(
                    subjectListOptions,
                    vm.isMarkableSubjectAttendance
                );
                return InstitutionStudentAttendancesSvc.getPeriodOptions(
                    vm.configClassId(),
                    vm.selectedAcademicPeriod,
                    vm.selectedDay,
                    vm.selectedEducationGrade,
                    vm.selectedWeekStartDate,
                    vm.selectedWeekEndDate
                ); //POCOR-7183 add params vm.selectedWeekStartDate, vm.selectedWeekEndDate
            }, vm.error)
            .then(function (attendancePeriodOptions) {
                vm.updateAttendancePeriodList(attendancePeriodOptions);
                return InstitutionStudentAttendancesSvc.getIsMarked(
                    vm.getIsMarkedParams()
                );
            }, vm.error)
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                return InstitutionStudentAttendancesSvc.getClassStudent(
                    vm.getClassStudentParams()
                );
            }, vm.error)
            .then(function (classStudents) {
                // POCOR-9881: only blank the list when actually in Subject mode (see the
                // matching comment in the init chain above for why).
                if (
                    vm.selectedAttendanceBy == "subject" &&
                    vm.isMarkableSubjectAttendance == true &&
                    vm.subjectListOptions.length == 0
                ) {
                    classStudents = [];
                }
                vm.updateClassStudentList(classStudents);
            }, vm.error)
            .finally(function () {
                if (vm.selectedAttendanceBy == "subject") {
                    vm.selectedAttendancePeriod = "";
                } else {
                    vm.selectedSubject = "";
                }
                // console.log("attendancePeriod", vm.selectedAttendancePeriod);
                // console.log("subjectlist", vm.selectedSubject);
                vm.setGridData();
                vm.setColumnDef();
                UtilsSvc.isAppendLoader(false);
            });
    };
    //POCOR-8874 end

    // button events
    vm.onEditClick = function () {
        vm.action = "edit";
        vm.gridOptions.context.mode = vm.action;
        vm.setColumnDef();
        AlertSvc.info($scope, "Attendances will be automatically saved.");
        //ticket POCOR-6658 Starts=> comment savePeriodMarked function becuase it is not working for multigrade class
        //InstitutionStudentAttendancesSvc.savePeriodMarked(vm.getPeriodMarkedParams(), $scope);
        InstitutionStudentAttendancesSvc.editSavePeriodMarked(
            vm.getPeriodMarkedParams(),
            $scope
        );
        //ticket POCOR-6658 Ends
    };

    vm.onBackClick = function () {
        vm.action = "view";
        vm.gridOptions.context.mode = vm.action;
        UtilsSvc.isAppendLoader(true);
        InstitutionStudentAttendancesSvc.getIsMarked(vm.getIsMarkedParams())
            .then(function (isMarked) {
                vm.updateIsMarked(isMarked);
                // POCOR-9946: Class "All" - Edit just marked the day for every class of the
                // subject, so reload the students to pick up their classes' markers
                if (vm.isAllClasses()) {
                    return InstitutionStudentAttendancesSvc.getClassStudent(vm.getClassStudentParams())
                        .then(function (classStudents) {
                            vm.updateClassStudentList(classStudents);
                            vm.setGridData();
                        });
                }
            }, vm.error)
            .then(function () {
                vm.setColumnDef();
                vm.countStudentData();
                AlertSvc.reset($scope);
            }, vm.error)
            .finally(function () {
                UtilsSvc.isAppendLoader(false);
            });
    };
    // POCOR-9955: attendance of a non-editable Academic Period stays viewable but cannot be
    // added/edited - Administration > Academic Periods > Editable = No
    vm.isAcademicPeriodEditable = function () {
        for (var i = 0; i < vm.academicPeriodOptions.length; i++) {
            if (vm.academicPeriodOptions[i].id == vm.selectedAcademicPeriod) {
                var editable = vm.academicPeriodOptions[i].editable;
                return angular.isUndefined(editable) || editable === true || editable == 1;
            }
        }
        return true;
    };

    //POCOR-9652: returns true when the currently selected day is flagged as No Scheduled Classes
    vm.isNoScheduledDay = function () {
        return vm.classStudentList.length > 0 && vm.classStudentList[0].no_scheduled_class == 1;
    };

    vm.onNoScheduledClick = function () {
        var alreadySet = vm.isNoScheduledDay();
        // console.log('[TEMP-LOG] onNoScheduledClick: alreadySet=' + alreadySet + ' (true=UNDO, false=SET)'); //POCOR-9652
        vm.action = "view";
        vm.gridOptions.context.mode = vm.action;
        vm.noScheduledSaving = true; //POCOR-9617: block any concurrent in-flight changeClass from overwriting
        UtilsSvc.isAppendLoader(true);

        InstitutionStudentAttendancesSvc.getNoScheduledClassMarked(vm.getIsMarkedParams())
            .then(function () { AlertSvc.reset($scope); }, vm.error)
            .finally(function () {
                //POCOR-9617: always reload from DB after save attempt — DB has no_scheduled_class=1
                //even if PHP returned 500, the INSERT/UPDATE may have committed before the crash
                vm.noScheduledSaving = false;
                UtilsSvc.isAppendLoader(false);
                // console.log('[TEMP-LOG] onNoScheduledClick: reloading class data after toggle'); //POCOR-9652
                vm.changeClass();
            });
    };

    vm.onExcelClick = function () {
        var excelUrlWithQuery =
            vm.excelUrl +
            "?" +
            "institution_id=" +
            vm.institutionId +
            "&" +
            "academic_period_id=" +
            vm.selectedAcademicPeriod +
            "&" +
            "class_id=" +
            vm.selectedClass;

        window.location.href = excelUrlWithQuery;
        return;
    };

    vm.updateClassRoles = function (selectedClass) {
        var selectedClass = selectedClass;
        var classListOptions = vm.classListOptions;
        if (classListOptions.length > 0) {
            angular.forEach(classListOptions, function (value, key) {
                if (value.SecurityRoleFunctions) {
                    if (value.id == selectedClass) {
                        vm.permissionView = value.SecurityRoleFunctions._view;
                        vm.permissionEdit = value.SecurityRoleFunctions._edit;
                    }
                }
            });
        }
    };
}
