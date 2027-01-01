<?php

namespace App\Enums;

/**
 * Every ability the application checks. Each case is registered as a Gate.
 * Super Admin passes every check, so it is never listed as a holder.
 */
enum Permission: string
{
    case ViewProducts = 'view-products';
    case CreateProducts = 'create-products';
    case UpdateProducts = 'update-products';
    case ArchiveProducts = 'archive-products';
    case ManagePrices = 'manage-prices';
    case ViewInventory = 'view-inventory';
    case RequestInventoryAdjustment = 'request-inventory-adjustment';
    case RecordInventoryCount = 'record-inventory-count';
    case ReportInventoryIncident = 'report-inventory-incident';
    case VerifyInventoryIncident = 'verify-inventory-incident';
    case ApproveInventoryAdjustment = 'approve-inventory-adjustment';
    case ViewSuppliers = 'view-suppliers';
    case ManageSuppliers = 'manage-suppliers';
    case CreatePurchaseRequest = 'create-purchase-request';
    case ReviewPurchaseRequest = 'review-purchase-request';
    case ManagePurchaseOrders = 'manage-purchase-orders';
    case ApprovePurchaseOrder = 'approve-purchase-order';
    case ReceiveGoods = 'receive-goods';
    case ManageSupplierReturns = 'manage-supplier-returns';
    case ViewSalesReports = 'view-sales-reports';
    case ViewFinancialReports = 'view-financial-reports';
    case ApproveVoid = 'approve-void';
    case ApproveRefund = 'approve-refund';
    case ManageExpenses = 'manage-expenses';
    case ApproveExpense = 'approve-expense';
    case ViewMembers = 'view-members';
    case ManageLoyaltyRules = 'manage-loyalty-rules';
    case AdjustLoyaltyPoints = 'adjust-loyalty-points';
    case ViewVouchers = 'view-vouchers';
    case ManageVouchers = 'manage-vouchers';
    case ManageWebsiteContent = 'manage-website-content';
    case ViewContactInquiries = 'view-contact-inquiries';
    case ManageContactInquiries = 'manage-contact-inquiries';
    case UsePos = 'use-pos';
    case ManageCashierShift = 'manage-cashier-shift';
    case RequestVoid = 'request-void';
    case RequestRefund = 'request-refund';
    case RedeemVouchers = 'redeem-vouchers';
    case ViewOwnLoyalty = 'view-own-loyalty';
    case ClaimVouchers = 'claim-vouchers';
    case ViewSystemHealth = 'view-system-health';
    case ManageSupportTickets = 'manage-support-tickets';
    case ManageMaintenance = 'manage-maintenance';
    case ManageBackups = 'manage-backups';
    case ViewSecurityEvents = 'view-security-events';
    case ViewUsers = 'view-users';
    case CreateUsers = 'create-users';
    case UpdateUsers = 'update-users';
    case ManagePermissions = 'manage-permissions';
    case ManageSystemSettings = 'manage-system-settings';
    case ViewAuditLogs = 'view-audit-logs';

    public function label(): string
    {
        return $this === self::UsePos ? 'Use the point of sale' : ucfirst(str_replace('-', ' ', $this->value));
    }

    /** A heading for the permissions page. */
    public function group(): string
    {
        return match (true) {
            str_contains($this->value, 'product'), $this === self::ManagePrices => 'Products',
            str_contains($this->value, 'inventory') => 'Stock',
            str_contains($this->value, 'supplier'), str_contains($this->value, 'purchase'), $this === self::ReceiveGoods => 'Purchasing',
            str_contains($this->value, 'reports'), str_contains($this->value, 'expense'), in_array($this, [self::ApproveVoid, self::ApproveRefund], true) => 'Sales and money',
            in_array($this, [self::ViewMembers, self::ManageLoyaltyRules, self::AdjustLoyaltyPoints, self::ViewVouchers, self::ManageVouchers], true) => 'Members and vouchers',
            $this === self::ManageWebsiteContent, str_contains($this->value, 'inquiries') => 'Website',
            default => 'General',
        };
    }

    /** The role this permission can be given to; null means Super Admin only. */
    public function assignableTo(): ?Role
    {
        return match ($this) {
            self::UsePos, self::ManageCashierShift, self::RequestVoid, self::RequestRefund, self::RedeemVouchers => Role::Cashier,
            self::ViewOwnLoyalty, self::ClaimVouchers => Role::Customer,
            self::ViewSystemHealth, self::ManageSupportTickets, self::ManageMaintenance, self::ManageBackups, self::ViewSecurityEvents => Role::It,
            self::ViewUsers, self::CreateUsers, self::UpdateUsers, self::ManagePermissions, self::ManageSystemSettings, self::ViewAuditLogs => null,
            default => Role::Admin,
        };
    }

    /** Approvals, prices and anything that gives away money stay with Super Admin until granted on the permissions page. */
    public function isGrantedByDefault(): bool
    {
        return ! in_array($this, [
            self::ArchiveProducts, self::ManagePrices, self::ApproveInventoryAdjustment, self::ReviewPurchaseRequest, self::ApprovePurchaseOrder,
            self::ApproveVoid, self::ApproveRefund, self::ApproveExpense, self::ManageLoyaltyRules, self::AdjustLoyaltyPoints, self::ManageVouchers,
            self::ViewFinancialReports,
        ], true);
    }

    /** @return list<self> */
    public static function assignableFor(Role $role): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission) => $permission->assignableTo() === $role));
    }
}
