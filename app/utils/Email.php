<?php

namespace App\Utils;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class Email
{
    private ?PHPMailer $mailer;

    public function __construct()
    {
        $this->mailer = null;
        
        // Initialize mailer if SMTP is fully configured
        if ($this->isSmtpConfigured()) {
            try {
                $this->mailer = new PHPMailer(true);
                $this->configure();
            } catch (Exception $e) {
                error_log("Failed to initialize PHPMailer: " . $e->getMessage());
                $this->mailer = null;
            }
        }
    }

    private function isSmtpConfigured(): bool
    {
        return !empty($_ENV['SMTP_USER']) && 
               !empty($_ENV['SMTP_PASS']) && 
               $_ENV['SMTP_USER'] !== 'your_gmail_email@gmail.com' &&
               $_ENV['SMTP_PASS'] !== 'your_16_char_app_password_here';
    }

    private function configure(): void
    {
        try {
            if (!$this->mailer) {
                throw new Exception("Mailer not initialized");
            }
            
            $this->mailer->isSMTP();
            $this->mailer->Host = $_ENV['SMTP_HOST'] ?? 'smtp.gmail.com';
            $this->mailer->SMTPAuth = true;
            $this->mailer->Username = $_ENV['SMTP_USER'] ?? '';
            $this->mailer->Password = $_ENV['SMTP_PASS'] ?? '';
            
            // Use string value for SMTPSecure
            $this->mailer->SMTPSecure = 'tls';
            
            $this->mailer->Port = (int)($_ENV['SMTP_PORT'] ?? 587);
            
            // Set From directly using properties instead of method
            $this->mailer->From = $_ENV['SMTP_FROM'] ?? 'noreply@fidelo.com';
            $this->mailer->FromName = $_ENV['SMTP_FROM_NAME'] ?? 'Fidelo';
            $this->mailer->CharSet = 'UTF-8';
        } catch (Exception $e) {
            throw new \Exception("Email configuration error: " . $e->getMessage());
        }
    }

    /**
     * Send email verification
     */
    public function sendEmailVerification(string $email, string $firstName, string $verificationLink): bool
    {
        if (!$this->mailer) {
            error_log("SMTP not configured - skipping email verification for $email");
            return true;
        }
        try {
            $this->mailer->addAddress($email);
            $this->mailer->Subject = "Verify Your Fidelo Account";
            $this->mailer->isHTML(true);
            $this->mailer->Body = $this->getEmailVerificationTemplate($firstName, $verificationLink);
            $this->mailer->AltBody = "Please verify your email by clicking: " . $verificationLink;
            
            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        } finally {
            if ($this->mailer) {
                $this->mailer->clearAddresses();
            }
        }
    }

    /**
     * Send password reset email
     */
    public function sendPasswordReset(string $email, string $firstName, string $resetLink): bool
    {
        if (!$this->mailer) {
            error_log("SMTP not configured - skipping password reset for $email");
            return true;
        }
        try {
            $this->mailer->addAddress($email);
            $this->mailer->Subject = "Reset Your Fidelo Password";
            $this->mailer->isHTML(true);
            $this->mailer->Body = $this->getPasswordResetTemplate($firstName, $resetLink);
            $this->mailer->AltBody = "Reset your password by clicking: " . $resetLink;
            
            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        } finally {
            if ($this->mailer) {
                $this->mailer->clearAddresses();
            }
        }
    }

    /**
     * Send welcome email
     */
    public function sendWelcome(string $email, string $firstName): bool
    {
        if (!$this->mailer) {
            error_log("SMTP not configured - skipping welcome email for $email");
            return true;
        }
        try {
            $this->mailer->addAddress($email);
            $this->mailer->Subject = "Welcome to Fidelo!";
            $this->mailer->isHTML(true);
            $this->mailer->Body = $this->getWelcomeTemplate($firstName);
            
            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        } finally {
            if ($this->mailer) {
                $this->mailer->clearAddresses();
            }
        }
    }

    /**
     * Send notification email
     */
    public function sendNotification(string $email, string $title, string $message, string $actionUrl = ""): bool
    {
        if (!$this->mailer) {
            error_log("SMTP not configured - skipping notification for $email");
            return true;
        }
        try {
            $this->mailer->addAddress($email);
            $this->mailer->Subject = $title;
            $this->mailer->isHTML(true);
            $this->mailer->Body = $this->getNotificationTemplate($title, $message, $actionUrl);
            
            return $this->mailer->send();
        } catch (Exception $e) {
            error_log("Email error: " . $e->getMessage());
            return false;
        } finally {
            if ($this->mailer) {
                $this->mailer->clearAddresses();
            }
        }
    }

    // Email Templates

    private function getEmailVerificationTemplate(string $firstName, string $link): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; }
                .content { padding: 20px; border: 1px solid #e0e0e0; }
                .button { display: inline-block; background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to Fidelo!</h1>
                </div>
                <div class='content'>
                    <p>Hi $firstName,</p>
                    <p>Thank you for creating your Fidelo account. Please verify your email address to get started.</p>
                    <p><a href='$link' class='button'>Verify Email Address</a></p>
                    <p>Or copy this link: <br> <small>$link</small></p>
                    <p>This link expires in 24 hours.</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 Fidelo. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function getPasswordResetTemplate(string $firstName, string $link): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; }
                .content { padding: 20px; border: 1px solid #e0e0e0; }
                .button { display: inline-block; background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
                .warning { background: #fff3cd; padding: 10px; border-radius: 5px; margin: 15px 0; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Reset Your Password</h1>
                </div>
                <div class='content'>
                    <p>Hi $firstName,</p>
                    <p>We received a request to reset your password. Click the button below to create a new password.</p>
                    <p><a href='$link' class='button'>Reset Password</a></p>
                    <div class='warning'>
                        <strong>Security Note:</strong> If you didn't request a password reset, ignore this email. Your account is safe.
                    </div>
                    <p>Or copy this link: <br> <small>$link</small></p>
                    <p>This link expires in 1 hour.</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 Fidelo. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function getWelcomeTemplate(string $firstName): string
    {
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; }
                .content { padding: 20px; border: 1px solid #e0e0e0; }
                .features { list-style: none; padding: 0; }
                .features li { padding: 8px 0; }
                .features li:before { content: '✓ '; color: #ff6347; font-weight: bold; margin-right: 8px; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>Welcome to Fidelo, $firstName!</h1>
                </div>
                <div class='content'>
                    <p>Your account is all set up and ready to go. Here's what you can do:</p>
                    <ul class='features'>
                        <li>Browse and purchase items from our marketplace</li>
                        <li>Post your own items for sale</li>
                        <li>Offer services and get bookings</li>
                        <li>Send and receive deliveries</li>
                        <li>Manage your wallet and payments</li>
                        <li>Connect with other users</li>
                    </ul>
                    <p>Get started now and explore the Fidelo community!</p>
                </div>
                <div class='footer'>
                    <p>&copy; 2024 Fidelo. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
    }

    private function getNotificationTemplate(string $title, string $message, string $actionUrl = ""): string
    {
        $actionButton = '';
        if ($actionUrl) {
            $actionButton = "<p><a href='$actionUrl' class='button'>View Details</a></p>";
        }

        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); padding: 20px; border-radius: 8px 8px 0 0; color: white; }
                .content { padding: 20px; border: 1px solid #e0e0e0; }
                .button { display: inline-block; background: linear-gradient(135deg, #f4a460 0%, #ff6347 100%); color: white; padding: 12px 30px; border-radius: 5px; text-decoration: none; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>$title</h2>
                </div>
                <div class='content'>
                    <p>$message</p>
                    $actionButton
                </div>
                <div class='footer'>
                    <p>&copy; 2024 Fidelo. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>";
    }
}

