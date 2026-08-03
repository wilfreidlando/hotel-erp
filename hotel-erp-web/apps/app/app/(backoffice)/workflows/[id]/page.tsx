import { WorkflowExecutionDetailPage } from "@/features/workflows/presentation/workflow-executions-page";

export default function Page({ params }: { params: { id: string } }) {
  return <WorkflowExecutionDetailPage executionId={params.id} />;
}