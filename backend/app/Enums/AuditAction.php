<?php

namespace App\Enums;

enum AuditAction: string
{
    case WorkflowPublished = 'workflow.published';
    case WorkflowPaused = 'workflow.paused';
    case WorkflowResumed = 'workflow.resumed';
    case WorkflowArchived = 'workflow.archived';
    case WorkflowRestored = 'workflow.restored';

    case EndpointTokenRotated = 'endpoint.token_rotated';
    case EndpointSecretRotated = 'endpoint.secret_rotated';
    case EndpointSecretsRevealed = 'endpoint.secrets_revealed';
    case EndpointSignaturePolicyChanged = 'endpoint.signature_policy_changed';

    case CredentialCreated = 'credential.created';
    case CredentialRotated = 'credential.rotated';
    case CredentialRevoked = 'credential.revoked';

    case MemberInvited = 'member.invited';
    case MemberInvitationRevoked = 'member.invitation_revoked';
    case MemberJoined = 'member.joined';
    case MemberRoleChanged = 'member.role_changed';
    case MemberRemoved = 'member.removed';

    case WorkspaceOwnershipTransferred = 'workspace.ownership_transferred';
    case WorkspaceDeleted = 'workspace.deleted';
    case WorkspaceRestored = 'workspace.restored';

    case ExecutionRetried = 'execution.retried';
    case ExecutionReplayed = 'execution.replayed';
    case ExecutionCancelled = 'execution.cancelled';

    case StepMarkedSucceeded = 'step.marked_succeeded';
    case StepRetriedAnyway = 'step.retried_anyway';
}
