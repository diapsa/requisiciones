<?php

namespace App\Enums;

/**
 * Which document a PDF export holds.
 */
enum DocumentType: string
{
    case Requisition = 'requisition';
    case ExpenseReport = 'expense_report';
    case RequisitionsReport = 'requisitions_report';
}
