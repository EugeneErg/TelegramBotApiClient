<?php

declare(strict_types=1);

namespace EugeneErg\TelegramBotApiClient\Domain\Passport;

/**
 * A section of the user's Telegram Passport.
 */
enum PassportElementType: string
{
    case PersonalDetails = 'personal_details';
    case Passport = 'passport';
    case DriverLicense = 'driver_license';
    case IdentityCard = 'identity_card';
    case InternalPassport = 'internal_passport';
    case Address = 'address';
    case UtilityBill = 'utility_bill';
    case BankStatement = 'bank_statement';
    case RentalAgreement = 'rental_agreement';
    case PassportRegistration = 'passport_registration';
    case TemporaryRegistration = 'temporary_registration';
    case PhoneNumber = 'phone_number';
    case Email = 'email';

    public function isIdentityDocument(): bool
    {
        return in_array($this, [self::Passport, self::DriverLicense, self::IdentityCard, self::InternalPassport], true);
    }

    public function isAddressDocument(): bool
    {
        return in_array($this, [self::UtilityBill, self::BankStatement, self::RentalAgreement, self::PassportRegistration, self::TemporaryRegistration], true);
    }
}
