<?php

declare(strict_types=1);

/*
 * This file is part of the Wahl-Dokumente package.
 * (c) dknx01/Wahl-Dokumente
 */

namespace App\Form;

use App\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\PasswordStrength;

class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<string> $assignable */
        $assignable = $options['assignable_roles'];
        $required = $options['password_required'];

        $builder
            ->add('email', EmailType::class, [
                'label' => 'user.email',
            ])
            ->add('roles', ChoiceType::class, [
                'label' => 'user.role',
                'choices' => array_combine(
                    array_map(static fn (string $role): string => 'user.role.'.$role, $assignable),
                    $assignable,
                ),
                'expanded' => false,
                'multiple' => false,
                'placeholder' => false,
                'disabled' => $options['lock_role'],
                'help' => $options['lock_role'] ? 'user.role.locked' : null,
            ])
            ->add('oidc', CheckboxType::class, [
                        'label' => 'user.oidc',
                        'required' => false,
                        'attr' => [
                            'class' => 'bc-switch',
                            'role' => 'switch',
                        ],
                ])
            ->add('plainPassword', RepeatedType::class, [
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => $required,
                'first_options' => [
                    'label' => 'user.password',
                    'help' => $required ? null : 'user.password.keep',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'second_options' => [
                    'label' => 'user.password_repeat',
                    'attr' => ['autocomplete' => 'new-password'],
                ],
                'invalid_message' => 'user.password.mismatch',
                'constraints' => array_filter([
                    $required ? new NotBlank(message: 'user.password.required') : null,
                    new Length(min: 12, minMessage: 'user.password.too_short'),
                    new PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM),
                ]),
            ]);

        // one role per user (the hierarchy covers the lower ones)
        $builder->get('roles')->addModelTransformer(new CallbackTransformer(
            static fn (?array $roles): string => match (true) {
                \in_array('ROLE_SUPERADMIN', $roles ?? [], true) => 'ROLE_SUPERADMIN',
                \in_array('ROLE_ADMIN', $roles ?? [], true) => 'ROLE_ADMIN',
                default => 'ROLE_USER',
            },
            static fn (?string $role): array => [$role ?: 'ROLE_USER'],
        ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'translation_domain' => 'admin',
            'assignable_roles' => ['ROLE_USER', 'ROLE_ADMIN'],
            'password_required' => true,
            'lock_role' => false,
        ]);
        $resolver->setAllowedTypes('assignable_roles', 'array');
        $resolver->setAllowedTypes('password_required', 'bool');
        $resolver->setAllowedTypes('lock_role', 'bool');
    }
}
